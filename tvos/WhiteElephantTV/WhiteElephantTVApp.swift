import SwiftUI

@main
struct WhiteElephantTVApp: App {
    /// The game's join code, shown on the host's control panel.
    @AppStorage("gameCode") private var gameCode: String = ""

    var body: some Scene {
        WindowGroup {
            RootView(gameCode: $gameCode)
        }
    }
}

struct RootView: View {
    /// The Laravel app's address (its APP_URL), from the `SERVER_URL` build
    /// setting: https://we.krakero.dev unless a local build overrides it.
    private static let serverURL = URL(string: Bundle.main.object(forInfoDictionaryKey: "ServerURL") as? String ?? "")!

    @Binding var gameCode: String
    @State private var store: GameStore?
    @State private var showingSetup = false

    var body: some View {
        Group {
            if let store, !showingSetup {
                DisplayView(store: store, onSettings: { showingSetup = true })
            } else {
                SetupView(gameCode: $gameCode) {
                    showingSetup = false
                    connect()
                }
            }
        }
        .onAppear(perform: connect)
    }

    private func connect() {
        store?.stop()
        guard !gameCode.isEmpty else {
            store = nil
            return
        }
        let newStore = GameStore(serverURL: Self.serverURL, gameCode: gameCode)
        newStore.start()
        store = newStore
    }
}

struct SetupView: View {
    @Binding var gameCode: String
    var onSave: () -> Void
    @State private var codeDraft = ""

    private var cleanCode: String {
        codeDraft.uppercased().filter { $0.isLetter || $0.isNumber }
    }

    var body: some View {
        ZStack {
            StageView()
            form
        }
    }

    private var form: some View {
        VStack(spacing: 40) {
            InkText("White Elephant", font: .display(96), stroke: 5, shadow: 7)
            Text("Enter the game code from the host panel.")
                .font(.system(size: 32, weight: .semibold))
                .foregroundStyle(Color.snow)
            TextField("Game code", text: $codeDraft)
                .textInputAutocapitalization(.characters)
                .autocorrectionDisabled()
                .frame(width: 900)
            Button("Connect", action: {
                gameCode = cleanCode
                onSave()
            })
            .disabled(cleanCode.isEmpty)
        }
        .padding(80)
        .onAppear {
            codeDraft = gameCode
        }
    }
}
