import SwiftUI

@main
struct WhiteElephantTVApp: App {
    /// The Laravel app's address (its APP_URL). Defaults to the `ServerURL`
    /// build setting and can be changed on the TV from the setup screen.
    @AppStorage("serverURL") private var serverURL: String = Bundle.main.object(forInfoDictionaryKey: "ServerURL") as? String ?? ""

    var body: some Scene {
        WindowGroup {
            RootView(serverURL: $serverURL)
        }
    }
}

struct RootView: View {
    @Binding var serverURL: String
    @State private var store: GameStore?
    @State private var showingSetup = false

    var body: some View {
        Group {
            if let store, !showingSetup {
                DisplayView(store: store, onSettings: { showingSetup = true })
            } else {
                SetupView(serverURL: $serverURL) {
                    showingSetup = false
                    connect()
                }
            }
        }
        .onAppear(perform: connect)
    }

    private func connect() {
        store?.stop()
        guard let url = URL(string: serverURL.trimmingCharacters(in: .whitespaces)), url.scheme?.hasPrefix("http") == true else {
            store = nil
            return
        }
        let newStore = GameStore(serverURL: url)
        newStore.start()
        store = newStore
    }
}

struct SetupView: View {
    @Binding var serverURL: String
    var onSave: () -> Void
    @State private var draft = ""

    var body: some View {
        VStack(spacing: 40) {
            Text("🎁 White Elephant").font(.system(size: 76, weight: .heavy))
            Text("Enter the party app's address, the same as its APP_URL.")
                .foregroundStyle(.secondary)
            TextField("https://example.com", text: $draft)
                .keyboardType(.URL)
                .textContentType(.URL)
                .frame(width: 900)
            Button("Connect", action: {
                serverURL = draft
                onSave()
            })
            .disabled(URL(string: draft)?.scheme?.hasPrefix("http") != true)
        }
        .padding(80)
        .onAppear { draft = serverURL }
    }
}
