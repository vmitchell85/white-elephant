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
    let upNext: [Person]
    let gifts: [Gift]
    let wrappedCount: Int
    let wordCloud: Bool
    let maxSteals: Int
    let playerCount: Int
    let numberVote: NumberVote

    /// Guests' answers to "Should we show everyone's numbers during the game?".
    struct NumberVote: Decodable, Equatable {
        let yes: Int
        let no: Int
    }
    let joinUrl: String
    let qrUrl: String
    /// The Reverb channel that announces this game's changes, `game.{code}`.
    let channel: String
    let reverb: Reverb
}
