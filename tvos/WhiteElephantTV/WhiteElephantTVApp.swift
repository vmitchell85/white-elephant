import SwiftUI

@main
struct WhiteElephantTVApp: App {
    /// The Laravel app's address (its APP_URL). Defaults to the `ServerURL`
    /// build setting and can be changed on the TV from the setup screen.
    @AppStorage("serverURL") private var serverURL: String = Bundle.main.object(forInfoDictionaryKey: "ServerURL") as? String ?? ""
    /// The game's join code, shown on the host's control panel.
    @AppStorage("gameCode") private var gameCode: String = ""

    var body: some Scene {
        WindowGroup {
            RootView(serverURL: $serverURL, gameCode: $gameCode)
        }
    }
}

struct RootView: View {
    @Binding var serverURL: String
    @Binding var gameCode: String
    @State private var store: GameStore?
    @State private var showingSetup = false

    var body: some View {
        Group {
            if let store, !showingSetup {
                DisplayView(store: store, onSettings: { showingSetup = true })
            } else {
                SetupView(serverURL: $serverURL, gameCode: $gameCode) {
                    showingSetup = false
                    connect()
                }
            }
        }
        .onAppear(perform: connect)
    }

    private func connect() {
        store?.stop()
        guard let url = URL(string: serverURL.trimmingCharacters(in: .whitespaces)), url.scheme?.hasPrefix("http") == true, !gameCode.isEmpty else {
            store = nil
            return
        }
        let newStore = GameStore(serverURL: url, gameCode: gameCode)
        newStore.start()
        store = newStore
    }
}

struct SetupView: View {
    @Binding var serverURL: String
    @Binding var gameCode: String
    var onSave: () -> Void
    @State private var draft = ""
    @State private var codeDraft = ""

    private var cleanCode: String {
        codeDraft.uppercased().filter { $0.isLetter || $0.isNumber }
    }

    var body: some View {
        VStack(spacing: 40) {
            Text("🎁 White Elephant").font(.system(size: 76, weight: .heavy))
            Text("Enter the party app's address (its APP_URL) and the game code from the host panel.")
                .foregroundStyle(.secondary)
            TextField("https://example.com", text: $draft)
                .keyboardType(.URL)
                .textContentType(.URL)
                .frame(width: 900)
            TextField("Game code", text: $codeDraft)
                .textInputAutocapitalization(.characters)
                .autocorrectionDisabled()
                .frame(width: 900)
            Button("Connect", action: {
                serverURL = draft
                gameCode = cleanCode
                onSave()
            })
            .disabled(URL(string: draft)?.scheme?.hasPrefix("http") != true || cleanCode.isEmpty)
        }
        .padding(80)
        .onAppear {
            draft = serverURL
            codeDraft = gameCode
        }
    }
}
