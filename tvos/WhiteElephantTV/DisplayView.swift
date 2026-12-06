import CoreImage.CIFilterBuiltins
import SwiftUI

/// The TV screen, matching the web /display page ("gift cards" layout): a
/// "Now up" header, the steal-chain banner, a grid of every gift, and a
/// sidebar with the next three players and the join QR code.
///
/// It uses the whole screen, ignoring tvOS's safe-area margins, and sizes the
/// gift tiles and their text to fill whatever room the grid has left.
struct DisplayView: View {
    let store: GameStore
    var onSettings: () -> Void

    private static let red = Color(red: 0.725, green: 0.110, blue: 0.110)
    private static let yellow = Color(red: 0.980, green: 0.800, blue: 0.082)
    private static let cardGreen = Color(red: 0.114, green: 0.231, blue: 0.173)
    private static let lockBlue = Color(red: 0.376, green: 0.647, blue: 0.980)

    /// Gap between the screen edge, the columns, and the cards.
    private static let edge: CGFloat = 28
    private static let gap: CGFloat = 16

    var body: some View {
        ZStack {
            LinearGradient(colors: [Color(red: 0.059, green: 0.165, blue: 0.114), Color(red: 0.039, green: 0.078, blue: 0.063)],
                           startPoint: .topLeading, endPoint: .bottomTrailing)

            if let state = store.state {
                GeometryReader { screen in
                    HStack(alignment: .top, spacing: Self.edge) {
                        main(state)
                        sidebar(state).frame(width: screen.size.width * 0.25)
                    }
                    .padding(Self.edge)
                }
            } else {
                VStack(spacing: 20) {
                    ProgressView()
                    Text(store.error ?? "Connecting to \(store.serverURL.host() ?? "")…").foregroundStyle(.secondary)
                }
            }
        }
        .ignoresSafeArea()
        .foregroundStyle(.white)
        .focusable()
        .onPlayPauseCommand(perform: onSettings)
        .animation(.easeInOut(duration: 0.3), value: store.state)
    }

    // MARK: Main column

    private func main(_ state: GameState) -> some View {
        VStack(alignment: .leading, spacing: Self.gap) {
            VStack(alignment: .leading, spacing: 0) {
                if let current = state.current {
                    Text(state.status == "final_swap" ? "FINAL SWAP" : "NOW UP").font(.system(size: 34, weight: .semibold)).opacity(0.8)
                    Text("#\(current.number ?? 0) \(current.name)").font(.system(size: 120, weight: .heavy)).lineLimit(1).minimumScaleFactor(0.4)
                } else {
                    Text(state.name).font(.system(size: 110, weight: .heavy)).lineLimit(1).minimumScaleFactor(0.4)
                }
                Text(state.prompt).font(.system(size: 36)).opacity(0.85).lineLimit(1).minimumScaleFactor(0.6)
            }
            .frame(maxWidth: .infinity, alignment: .leading)
            .padding(.horizontal, 36).padding(.vertical, 20)
            .background(Self.red, in: RoundedRectangle(cornerRadius: 20))

            if let banner = state.banner {
                Text(banner)
                    .font(.system(size: 34, weight: .semibold))
                    .foregroundStyle(Color(white: 0.13))
                    .lineLimit(2)
                    .minimumScaleFactor(0.6)
                    .frame(maxWidth: .infinity, alignment: .leading)
                    .padding(.horizontal, 28).padding(.vertical, 14)
                    .background(Self.yellow, in: RoundedRectangle(cornerRadius: 16))
            }

            GeometryReader { area in
                giftGrid(state, in: area.size)
            }
        }
        .frame(maxWidth: .infinity, maxHeight: .infinity, alignment: .topLeading)
    }

    // MARK: Gift grid

    private enum Tile: Hashable {
        case gift(GameState.Gift)
        case wrapped(Int)
    }

    /// Picks the column count that gives the biggest tiles for the space,
    /// keeping tiles no taller than they are wide.
    private static func layout(count: Int, in size: CGSize) -> (columns: Int, width: CGFloat, height: CGFloat) {
        var best = (columns: 1, width: size.width, height: min(size.height, size.width))
        var bestArea: CGFloat = 0
        for columns in 2...8 {
            let rows = max(1, Int(ceil(Double(count) / Double(columns))))
            let width = (size.width - gap * CGFloat(columns - 1)) / CGFloat(columns)
            let height = min((size.height - gap * CGFloat(rows - 1)) / CGFloat(rows), width * 0.75)
            if width * height > bestArea {
                bestArea = width * height
                best = (columns, width, height)
            }
        }
        return best
    }

    private func giftGrid(_ state: GameState, in size: CGSize) -> some View {
        let tiles = state.gifts.map(Tile.gift) + (0..<state.wrappedCount).map(Tile.wrapped)
        let layout = Self.layout(count: max(tiles.count, 1), in: size)
        let rows = stride(from: 0, to: tiles.count, by: layout.columns).map { Array(tiles[$0..<min($0 + layout.columns, tiles.count)]) }

        return VStack(alignment: .leading, spacing: Self.gap) {
            ForEach(rows, id: \.self) { row in
                HStack(spacing: Self.gap) {
                    ForEach(row, id: \.self) { tile in
                        Group {
                            switch tile {
                            case let .gift(gift): giftCard(gift, maxSteals: state.maxSteals, height: layout.height)
                            case .wrapped: wrappedCard(height: layout.height)
                            }
                        }
                        .frame(width: layout.width, height: layout.height)
                    }
                }
            }
        }
    }

    private func giftCard(_ gift: GameState.Gift, maxSteals: Int, height: CGFloat) -> some View {
        let text = min(height * 0.2, 56)
        return VStack(alignment: .leading, spacing: text * 0.15) {
            Text(gift.name)
                .font(.system(size: text, weight: .bold))
                .lineLimit(2)
                .minimumScaleFactor(0.6)
                .padding(.trailing, gift.locked ? text * 3.2 : 0)
            Text(gift.holder?.name ?? "")
                .font(.system(size: text * 0.8))
                .opacity(0.8)
                .lineLimit(1)
                .minimumScaleFactor(0.6)
            Spacer(minLength: 0)
            Text(String(repeating: "●", count: min(gift.steals, maxSteals)) + String(repeating: "○", count: max(0, maxSteals - gift.steals)))
                .font(.system(size: text * 0.85))
                .tracking(text * 0.2)
        }
        .padding(text * 0.55)
        .frame(maxWidth: .infinity, maxHeight: .infinity, alignment: .topLeading)
        .background(Self.cardGreen, in: RoundedRectangle(cornerRadius: 16))
        .overlay(alignment: .topTrailing) {
            if gift.locked {
                Text("LOCKED")
                    .font(.system(size: text * 0.6, weight: .heavy))
                    .foregroundStyle(.black)
                    .padding(.horizontal, text * 0.3).padding(.vertical, text * 0.1)
                    .background(Self.lockBlue, in: RoundedRectangle(cornerRadius: 6))
                    .padding(text * 0.4)
            }
        }
        .overlay {
            if gift.locked {
                RoundedRectangle(cornerRadius: 16).stroke(Self.lockBlue, lineWidth: 5)
            }
        }
    }

    private func wrappedCard(height: CGFloat) -> some View {
        Text("🎁 Wrapped")
            .font(.system(size: min(height * 0.2, 56), weight: .bold))
            .lineLimit(1)
            .minimumScaleFactor(0.5)
            .padding(.horizontal, 8)
            .frame(maxWidth: .infinity, maxHeight: .infinity)
            .background(WrappingPaper().clipShape(RoundedRectangle(cornerRadius: 16)))
    }

    // MARK: Sidebar

    private func sidebar(_ state: GameState) -> some View {
        VStack(spacing: Self.gap) {
            VStack(alignment: .leading, spacing: 0) {
                Text("Up next").font(.system(size: 40, weight: .bold)).padding(.bottom, 6)
                if state.upNext.isEmpty {
                    Text(state.status == "setup" ? "\(state.playerCount) joined so far" : "Nobody else waiting")
                        .font(.system(size: 34)).opacity(0.6).padding(.vertical, 8)
                }
                ForEach(state.upNext, id: \.self) { person in
                    HStack {
                        Text("#\(person.number ?? 0)").fontWeight(.bold)
                        Spacer()
                        Text(person.name).lineLimit(1).minimumScaleFactor(0.6)
                    }
                    .font(.system(size: 40))
                    .padding(.vertical, 10)
                    .overlay(alignment: .bottom) { Rectangle().fill(.white.opacity(0.13)).frame(height: 1) }
                }
            }
            .padding(24)
            .frame(maxWidth: .infinity, alignment: .leading)
            .background(.black.opacity(0.4), in: RoundedRectangle(cornerRadius: 20))

            VStack(spacing: 12) {
                Text("Scan to join").font(.system(size: 40, weight: .bold))
                QRCodeView(text: state.joinUrl)
                    .padding(16)
                    .background(.white, in: RoundedRectangle(cornerRadius: 12))
                    .frame(maxHeight: .infinity)
                Text(state.joinUrl.replacingOccurrences(of: #"^https?://"#, with: "", options: .regularExpression))
                    .font(.system(size: 30)).opacity(0.75).lineLimit(1).minimumScaleFactor(0.5)
                if !store.isLive {
                    Text("Reconnecting…").font(.system(size: 22)).foregroundStyle(Self.yellow)
                }
            }
            .padding(24)
            .frame(maxWidth: .infinity, maxHeight: .infinity)
            .background(.black.opacity(0.4), in: RoundedRectangle(cornerRadius: 20))
        }
        .frame(maxHeight: .infinity)
    }
}

/// Diagonal red stripes, like the web display's wrapped tiles.
private struct WrappingPaper: View {
    var body: some View {
        Canvas { context, size in
            context.fill(Path(CGRect(origin: .zero, size: size)), with: .color(Color(red: 0.498, green: 0.114, blue: 0.114)))
            let stripe: CGFloat = 18
            var x: CGFloat = -size.height
            while x < size.width {
                var path = Path()
                path.move(to: CGPoint(x: x, y: size.height))
                path.addLine(to: CGPoint(x: x + stripe, y: size.height))
                path.addLine(to: CGPoint(x: x + stripe + size.height, y: 0))
                path.addLine(to: CGPoint(x: x + size.height, y: 0))
                path.closeSubpath()
                context.fill(path, with: .color(Color(red: 0.6, green: 0.106, blue: 0.106)))
                x += stripe * 2
            }
        }
    }
}

/// A crisp QR code drawn with CoreImage.
struct QRCodeView: View {
    let text: String

    var body: some View {
        if let image = Self.render(text) {
            Image(decorative: image, scale: 1).interpolation(.none).resizable().scaledToFit()
        }
    }

    private static func render(_ text: String) -> CGImage? {
        let filter = CIFilter.qrCodeGenerator()
        filter.message = Data(text.utf8)
        filter.correctionLevel = "M"
        guard let output = filter.outputImage else { return nil }
        return CIContext().createCGImage(output, from: output.extent)
    }
}
