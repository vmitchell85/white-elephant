import Foundation

/// The JSON served by `GET /g/{code}/api/state` (see `Game::displayState()` in Laravel).
struct GameState: Decodable, Equatable {
    struct Person: Decodable, Equatable, Hashable {
        let number: Int?
        let name: String
    }

    struct Gift: Decodable, Hashable, Identifiable {
        let id: Int
        let name: String
        let holder: Person?
        let steals: Int
        let locked: Bool
        let blocked: Bool
    }

    struct Reverb: Decodable, Equatable {
        let key: String
        let host: String
        let port: Int
        let scheme: String
    }

    let name: String
    let status: String
    let current: Person?
    let prompt: String
    let banner: String?
    /// The players after the current one, as many as the host chose (up to 10).
    let upNext: [Person]
    /// Whether the host shows the "Up next" list at all.
    let showUpNext: Bool
    let gifts: [Gift]
    let wrappedCount: Int
    let wordCloud: Bool
    let maxSteals: Int
    let playerCount: Int
    /// The host's question and its answers so far; nil unless the host shows the results on the TV.
    let poll: Poll?

    struct Poll: Decodable, Equatable {
        struct Result: Decodable, Equatable, Hashable {
            let label: String
            let votes: Int
        }

        let question: String
        let results: [Result]
    }
    let joinUrl: String
    let qrUrl: String
    /// The Reverb channel that announces this game's changes, `game.{code}`.
    let channel: String
    let reverb: Reverb
}
