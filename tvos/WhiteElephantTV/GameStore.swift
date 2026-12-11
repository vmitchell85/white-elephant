import Foundation
import Observation

/// Loads one game's state from the Laravel app and reloads it whenever Reverb
/// sends `game.updated` on the game's public `game.{code}` channel. Polls
/// every 30 seconds as a fallback and reconnects the websocket when it drops.
@MainActor
@Observable
final class GameStore {
    var state: GameState?
    var error: String?
    var isLive = false

    let serverURL: URL
    let gameCode: String
    private var socket: URLSessionWebSocketTask?
    private var tasks: [Task<Void, Never>] = []

    private static let decoder: JSONDecoder = {
        let decoder = JSONDecoder()
        decoder.keyDecodingStrategy = .convertFromSnakeCase
        return decoder
    }()

    init(serverURL: URL, gameCode: String) {
        self.serverURL = serverURL
        self.gameCode = gameCode
    }

    func start() {
        stop()
        tasks.append(Task { [weak self] in
            while !Task.isCancelled {
                await self?.reload()
                try? await Task.sleep(for: .seconds(30))
            }
        })
        tasks.append(Task { [weak self] in
            while !Task.isCancelled {
                await self?.listen()
                self?.isLive = false
                try? await Task.sleep(for: .seconds(3))
            }
        })
    }

    func stop() {
        tasks.forEach { $0.cancel() }
        tasks = []
        socket?.cancel(with: .goingAway, reason: nil)
        socket = nil
        isLive = false
    }

    func reload() async {
        do {
            var request = URLRequest(url: serverURL.appending(path: "g/\(gameCode)/api/state"))
            request.setValue("application/json", forHTTPHeaderField: "Accept")
            let (data, response) = try await URLSession.shared.data(for: request)
            if (response as? HTTPURLResponse)?.statusCode == 404 {
                self.error = "There's no game with code \(gameCode). Press Play/Pause to change it."
                return
            }
            let newState = try Self.decoder.decode(GameState.self, from: data)
            if newState != state {
                state = newState
            }
            error = nil
        } catch {
            self.error = "Can't reach \(serverURL.host() ?? serverURL.absoluteString): \(error.localizedDescription)"
        }
    }

    /// One websocket session using the Pusher protocol that Reverb speaks.
    /// Returns when the connection closes.
    private func listen() async {
        if state == nil {
            await reload()
        }
        guard let reverb = state?.reverb, let channel = state?.channel else { return }

        var components = URLComponents()
        components.scheme = reverb.scheme == "https" ? "wss" : "ws"
        components.host = reverb.host
        components.port = reverb.port
        components.path = "/app/\(reverb.key)"
        components.queryItems = [
            URLQueryItem(name: "protocol", value: "7"),
            URLQueryItem(name: "client", value: "swift-tvos"),
            URLQueryItem(name: "version", value: "1.0"),
        ]
        guard let url = components.url else { return }

        let socket = URLSession.shared.webSocketTask(with: url)
        self.socket = socket
        socket.resume()

        while !Task.isCancelled {
            guard let message = try? await socket.receive() else { break }
            guard case let .string(text) = message,
                  let data = text.data(using: .utf8),
                  let json = try? JSONSerialization.jsonObject(with: data) as? [String: Any],
                  let event = json["event"] as? String
            else { continue }

            switch event {
            case "pusher:connection_established":
                try? await socket.send(.string(#"{"event":"pusher:subscribe","data":{"channel":"\#(channel)"}}"#))
            case "pusher_internal:subscription_succeeded":
                isLive = true
                await reload()
            case "pusher:ping":
                try? await socket.send(.string(#"{"event":"pusher:pong","data":{}}"#))
            case "game.updated":
                await reload()
            default:
                break
            }
        }
        socket.cancel(with: .goingAway, reason: nil)
    }
}
