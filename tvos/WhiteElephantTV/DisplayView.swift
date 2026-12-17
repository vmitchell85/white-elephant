import CoreImage.CIFilterBuiltins
import SwiftUI

/// The TV screen, matching the web /display page ("gift cards" layout): a
/// "Now up" header, the steal-chain banner, a grid of the opened gifts still
/// in play, and a sidebar with the host's question (when shown), who's up
/// next (when the host shows it), the join QR code, and the locked gifts.
///
/// When the host turns on the word cloud, it fills the whole screen. It all
/// sits on the web's game-show stage: a sunburst, lights, and snow.
///
/// It uses the whole screen, ignoring tvOS's safe-area margins, and sizes the
/// gift tiles and their text to fill whatever room the grid has left.
struct DisplayView: View {
    let store: GameStore
    var onSettings: () -> Void

    /// Gap between the screen edge, the columns, and the cards.
    private static let edge: CGFloat = 28
    private static let gap: CGFloat = 20
    /// Room at the top for the string of lights.
    private static let top = StageView.lightsHeight + 20

    var body: some View {
        ZStack {
            StageView()

            Group {
                if let state = store.state {
                    if state.wordCloud {
                        // Word cloud mode: the cloud fills the screen and everything else hides.
                        GeometryReader { area in
                            WordCloudView(gifts: state.gifts.filter { !$0.locked }, size: area.size)
                        }
                    } else if state.status == "setup" {
                        lobby(state)
                    } else {
                        GeometryReader { screen in
                            HStack(alignment: .top, spacing: Self.edge) {
                                main(state)
                                sidebar(state).frame(width: screen.size.width * 0.25)
                            }
                        }
                    }
                } else {
                    VStack(spacing: 20) {
                        ProgressView()
                        Text(store.error ?? "Connecting to \(store.serverURL.host() ?? "")…").font(.system(size: 32, weight: .semibold))
                    }
                    .frame(maxWidth: .infinity, maxHeight: .infinity)
                }
            }
            .padding(.horizontal, Self.edge + 14).padding(.top, Self.top).padding(.bottom, Self.edge + 10)
        }
        .ignoresSafeArea()
        .foregroundStyle(Color.snow)
        .focusable()
        .onPlayPauseCommand(perform: onSettings)
        // The TV shows the game for hours without anyone touching the remote, so keep the screensaver away.
        .onAppear { UIApplication.shared.isIdleTimerDisabled = true }
        .onDisappear { UIApplication.shared.isIdleTimerDisabled = false }
        .animation(.easeInOut(duration: 0.3), value: store.state)
    }

    // MARK: Lobby

    /// Before the game starts: a large QR code and how many people have joined.
    private func lobby(_ state: GameState) -> some View {
        GeometryReader { area in
            HStack(spacing: 80) {
                QRCodeView(text: state.joinUrl)
                    .padding(24)
                    .inkCard(.white, radius: 30, border: 7, shadow: 15)
                    .frame(width: area.size.height * 0.85, height: area.size.height * 0.85)
                VStack(spacing: 12) {
                    InkText(state.name, font: .display(96), stroke: 5, shadow: 6).lineLimit(2).minimumScaleFactor(0.5).multilineTextAlignment(.center)
                    Text("Scan to join").font(.system(size: 48, weight: .bold))
                    Text(joinText(state)).font(.system(size: 32, weight: .medium)).lineLimit(1).minimumScaleFactor(0.5)
                    InkText("\(state.playerCount)", font: .display(220), color: .gold, stroke: 12, shadow: 14).contentTransition(.numericText())
                    Text(state.playerCount == 1 ? "person has joined" : "people have joined").font(.system(size: 48, weight: .bold))
                    if let poll = state.poll {
                        pollView(poll, size: 34).padding(28).frame(width: 680).inkCard().padding(.top, 24)
                    }
                    if !store.isLive {
                        Text("Reconnecting…").font(.system(size: 24, weight: .semibold)).foregroundStyle(Color.gold)
                    }
                }
                .frame(maxWidth: .infinity)
            }
            .frame(width: area.size.width, height: area.size.height)
        }
    }

    /// The host's question with a bar per answer, matching the web display.
    private func pollView(_ poll: GameState.Poll, size: CGFloat) -> some View {
        let total = poll.results.reduce(0) { $0 + $1.votes }
        return VStack(alignment: .leading, spacing: size * 0.35) {
            Text(poll.question).font(.display(size * 1.15)).lineLimit(3).fixedSize(horizontal: false, vertical: true)
            ForEach(poll.results, id: \.self) { result in
                let share = total == 0 ? 0 : Double(result.votes) / Double(total)
                VStack(alignment: .leading, spacing: size * 0.15) {
                    HStack {
                        Text(result.label).lineLimit(1).minimumScaleFactor(0.7).layoutPriority(1)
                        Spacer(minLength: size * 0.4)
                        Text("\(result.votes) · \(Int((share * 100).rounded()))%").monospacedDigit().fixedSize()
                    }
                    .font(.system(size: size, weight: .medium))
                    GeometryReader { bar in
                        Capsule().fill(Color.pine.opacity(0.12))
                            .overlay(alignment: .leading) { Capsule().fill(Color.cranberry).frame(width: bar.size.width * share) }
                    }
                    .frame(height: size * 0.5)
                }
            }
        }
        .foregroundStyle(Color.pine)
    }

    // MARK: Main column

    private func main(_ state: GameState) -> some View {
        VStack(alignment: .leading, spacing: Self.gap) {
            VStack(alignment: .leading, spacing: 0) {
                if let current = state.current {
                    Text(state.status == "final_swap" ? "FINAL SWAP" : "NOW UP").font(.system(size: 30, weight: .black)).tracking(3)
                    InkText(current.number.map { "#\($0) \(current.name)" } ?? current.name, font: .display(120), stroke: 6, shadow: 8)
                        .lineLimit(1).minimumScaleFactor(0.4)
                } else {
                    InkText(state.name, font: .display(110), stroke: 6, shadow: 8).lineLimit(1).minimumScaleFactor(0.4)
                }
                Text(state.prompt).font(.system(size: 36, weight: .medium)).lineLimit(1).minimumScaleFactor(0.6)
            }
            .frame(maxWidth: .infinity, alignment: .leading)
            .padding(.horizontal, 40).padding(.vertical, 24)
            .inkCard(.cranberry, radius: 26, border: 6, shadow: 12)

            if let banner = state.banner {
                Text(banner)
                    .font(.system(size: 34, weight: .bold))
                    .foregroundStyle(Color.pine)
                    .lineLimit(2)
                    .minimumScaleFactor(0.6)
                    .frame(maxWidth: .infinity, alignment: .leading)
                    .padding(.horizontal, 30).padding(.vertical, 16)
                    .inkCard(.gold, radius: 20, shadow: 0)
            }

            GeometryReader { area in
                giftGrid(state, in: area.size)
            }
        }
        .frame(maxWidth: .infinity, maxHeight: .infinity, alignment: .topLeading)
    }

    // MARK: Gift grid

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
        // Only gifts still in play: no wrapped placeholders, and locked gifts are listed in the sidebar.
        let tiles = state.gifts.filter { !$0.locked }
        let layout = Self.layout(count: max(tiles.count, 1), in: size)
        let rows = stride(from: 0, to: tiles.count, by: layout.columns).map { Array(tiles[$0..<min($0 + layout.columns, tiles.count)]) }

        return VStack(alignment: .leading, spacing: Self.gap) {
            if tiles.isEmpty {
                Text(state.status == "setup" ? "Gifts show here once they are opened" : "No gifts in play yet")
                    .font(.system(size: 48, weight: .bold)).opacity(0.5)
                    .frame(width: size.width, height: size.height)
            }
            ForEach(rows, id: \.self) { row in
                HStack(spacing: Self.gap) {
                    ForEach(row) { gift in
                        giftCard(gift, maxSteals: state.maxSteals, height: layout.height)
                            .frame(width: layout.width, height: layout.height)
                    }
                }
            }
        }
    }

    /// The gift's name large at the top; steal dots bottom-left and the holder bottom-right.
    private func giftCard(_ gift: GameState.Gift, maxSteals: Int, height: CGFloat) -> some View {
        let text = min(height * 0.2, 56)
        return VStack(alignment: .leading, spacing: 0) {
            Text(gift.name)
                .font(.display(text * 1.35))
                .lineLimit(2)
                .minimumScaleFactor(0.5)
            Spacer(minLength: text * 0.2)
            HStack(alignment: .firstTextBaseline, spacing: text * 0.4) {
                Text(String(repeating: "●", count: min(gift.steals, maxSteals)) + String(repeating: "○", count: max(0, maxSteals - gift.steals)))
                    .font(.system(size: text * 0.75))
                    .foregroundStyle(Color.cranberry)
                    .tracking(text * 0.15)
                    .fixedSize()
                Spacer(minLength: 0)
                Text(gift.holder?.name ?? "")
                    .font(.system(size: text * 0.8, weight: .medium))
                    .opacity(0.75)
                    .lineLimit(1)
                    .minimumScaleFactor(0.6)
            }
        }
        .foregroundStyle(Color.pine)
        .padding(text * 0.6)
        .frame(maxWidth: .infinity, maxHeight: .infinity, alignment: .topLeading)
        .inkCard(radius: 20, shadow: 8)
    }

    // MARK: Sidebar

    /// Like the web page, which clips the sidebar, the locked gifts go when
    /// the question and a long "Up next" list leave no room for them.
    private func sidebar(_ state: GameState) -> some View {
        ViewThatFits(in: .vertical) {
            sidebarCards(state, showLocked: true)
            sidebarCards(state, showLocked: false)
        }
        .frame(maxHeight: .infinity, alignment: .top)
    }

    private func sidebarCards(_ state: GameState, showLocked: Bool) -> some View {
        VStack(spacing: Self.gap) {
            if let poll = state.poll {
                pollView(poll, size: 28)
                    .padding(24)
                    .frame(maxWidth: .infinity, alignment: .leading)
                    .inkCard()
            }
            if state.showUpNext {
                upNextCard(state)
            }

            if state.status == "setup" {
                bigJoinCard(state)
            } else {
                smallJoinCard(state)
                if showLocked {
                    lockedCard(state)
                }
            }
        }
    }

    /// The players after the current one. The host can list up to 10, so
    /// more than five go in two columns, read down the left one first.
    private func upNextCard(_ state: GameState) -> some View {
        let people = state.upNext
        let columns = people.count > 5 ? [Array(people.prefix((people.count + 1) / 2)), Array(people.dropFirst((people.count + 1) / 2))] : [people]
        let size: CGFloat = columns.count > 1 ? 30 : 38
        return VStack(alignment: .leading, spacing: 0) {
            Text("Up next").font(.display(44)).padding(.bottom, 4)
            if people.isEmpty {
                Text(state.status == "setup" ? "\(state.playerCount) joined so far" : "Nobody else waiting")
                    .font(.system(size: 32, weight: .medium)).opacity(0.6).padding(.vertical, 8)
            }
            HStack(alignment: .top, spacing: 24) {
                ForEach(columns.indices, id: \.self) { column in
                    VStack(spacing: 0) {
                        ForEach(columns[column], id: \.self) { person in
                            HStack {
                                Text(person.number.map { "#\($0)" } ?? "").fontWeight(.bold)
                                Spacer(minLength: 8)
                                Text(person.name).lineLimit(1).minimumScaleFactor(0.6)
                            }
                            .font(.system(size: size, weight: .medium))
                            .padding(.vertical, size * 0.25)
                            .overlay(alignment: .bottom) { DashedRule() }
                        }
                    }
                }
            }
        }
        .foregroundStyle(Color.pine)
        .padding(24)
        .frame(maxWidth: .infinity, alignment: .leading)
        .inkCard()
    }

    private func joinText(_ state: GameState) -> String {
        state.joinUrl.replacingOccurrences(of: #"^https?://"#, with: "", options: .regularExpression)
    }

    /// Before the game starts, the QR code fills the rest of the sidebar.
    private func bigJoinCard(_ state: GameState) -> some View {
        VStack(spacing: 12) {
            Text("Scan to join").font(.display(44))
            QRCodeView(text: state.joinUrl)
                .padding(16)
                .background(.white, in: RoundedRectangle(cornerRadius: 12))
                .frame(maxHeight: .infinity)
            Text(joinText(state))
                .font(.system(size: 30, weight: .medium)).lineLimit(1).minimumScaleFactor(0.5)
            if !store.isLive {
                Text("Reconnecting…").font(.system(size: 22, weight: .semibold)).foregroundStyle(Color.cranberry600)
            }
        }
        .foregroundStyle(Color.pine)
        .padding(24)
        .frame(maxWidth: .infinity, maxHeight: .infinity)
        .inkCard()
    }

    /// Gifts that can't be stolen any more, listed apart from the gifts in play.
    @ViewBuilder
    private func lockedCard(_ state: GameState) -> some View {
        let locked = state.gifts.filter(\.locked)
        if !locked.isEmpty {
            VStack(alignment: .leading, spacing: 0) {
                Text("🔒 Locked").font(.display(40)).padding(.bottom, 4)
                ForEach(locked) { gift in
                    VStack(alignment: .leading, spacing: 2) {
                        Text(gift.name).font(.system(size: 28, weight: .semibold)).lineLimit(1).minimumScaleFactor(0.6)
                        Text(gift.holder?.name ?? "").font(.system(size: 22, weight: .medium)).opacity(0.7).lineLimit(1)
                    }
                    .frame(maxWidth: .infinity, alignment: .leading)
                    .padding(.vertical, 8)
                    .overlay(alignment: .bottom) { DashedRule() }
                }
            }
            .foregroundStyle(Color.pine)
            .padding(24)
            .frame(maxWidth: .infinity, alignment: .leading)
            .inkCard()
        }
    }

    /// Once the game has started, a small QR code for late arrivals.
    private func smallJoinCard(_ state: GameState) -> some View {
        HStack(spacing: 16) {
            QRCodeView(text: state.joinUrl)
                .padding(6)
                .background(.white, in: RoundedRectangle(cornerRadius: 8))
                .frame(width: 130, height: 130)
            VStack(alignment: .leading, spacing: 4) {
                Text("Late? Scan to join").font(.system(size: 24, weight: .semibold))
                Text(joinText(state)).font(.system(size: 20, weight: .medium)).lineLimit(2).minimumScaleFactor(0.5)
                if !store.isLive {
                    Text("Reconnecting…").font(.system(size: 18, weight: .semibold)).foregroundStyle(Color.cranberry600)
                }
            }
        }
        .foregroundStyle(Color.pine)
        .padding(18)
        .frame(maxWidth: .infinity, alignment: .leading)
        .inkCard()
    }
}

/// The dashed divider under each row of a sidebar card.
private struct DashedRule: View {
    var body: some View {
        Line().stroke(Color.pine.opacity(0.2), style: StrokeStyle(lineWidth: 3, dash: [9, 6])).frame(height: 3)
    }

    private struct Line: Shape {
        func path(in rect: CGRect) -> Path {
            Path { $0.move(to: CGPoint(x: 0, y: rect.midY)); $0.addLine(to: CGPoint(x: rect.maxX, y: rect.midY)) }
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

/// The unlocked gifts as a word cloud, like the web display's: gifts stolen
/// more are bigger, and the words are as big as fits.
private struct WordCloudView: View {
    let gifts: [GameState.Gift]
    let size: CGSize

    private static let palette: [Color] = [.gold, .snow, .cranberry400, .gold300, .cream]
    private static let hGap: CGFloat = 0.6 // in ems

    var body: some View {
        if gifts.isEmpty {
            InkText("No gifts opened yet", font: .display(72), stroke: 4, shadow: 5)
                .frame(width: size.width, height: size.height)
        } else {
            let words = gifts.sorted { ($0.id * 7919) % 13 < ($1.id * 7919) % 13 }
            let base = Self.fittingSize(for: words, in: size)
            CenteredFlow(spacing: base * Self.hGap) {
                ForEach(words) { gift in
                    let size = base * Self.weight(gift)
                    InkText(gift.name, font: .display(size), color: Self.palette[gift.id % Self.palette.count],
                            stroke: size * 0.04, shadow: size * 0.05)
                        .lineLimit(1)
                        .fixedSize()
                }
            }
            .frame(width: size.width, height: size.height)
        }
    }

    private static func weight(_ gift: GameState.Gift) -> CGFloat {
        1 + CGFloat(gift.steals) * 0.45
    }

    /// Binary-searches the largest base font size whose wrapped lines fit.
    private static func fittingSize(for words: [GameState.Gift], in size: CGSize) -> CGFloat {
        var low: CGFloat = 8, high: CGFloat = 300
        for _ in 0..<18 {
            let mid = (low + high) / 2
            if fits(words, base: mid, in: size) { low = mid } else { high = mid }
        }
        return low
    }

    private static func fits(_ words: [GameState.Gift], base: CGFloat, in size: CGSize) -> Bool {
        let gap = base * hGap
        var totalHeight: CGFloat = 0
        var lineWidth: CGFloat = 0
        var lineTallest: CGFloat = 0
        for gift in words {
            let font = UIFont(name: "LilitaOne", size: base * weight(gift)) ?? .systemFont(ofSize: base * weight(gift), weight: .heavy)
            // Leave room for the ink outline and shadow around each word.
            let width = (gift.name as NSString).size(withAttributes: [.font: font]).width + font.pointSize * 0.13
            if width > size.width { return false }
            if lineWidth > 0, lineWidth + gap + width > size.width {
                totalHeight += lineTallest
                lineWidth = 0
                lineTallest = 0
            }
            lineWidth += (lineWidth > 0 ? gap : 0) + width
            lineTallest = max(lineTallest, font.lineHeight)
        }
        totalHeight += lineTallest
        // Leave a little room so rounding never pushes a line off screen.
        return totalHeight <= size.height * 0.95
    }
}

/// Lays out views in centered rows, wrapping when a row is full.
private struct CenteredFlow: Layout {
    var spacing: CGFloat

    func sizeThatFits(proposal: ProposedViewSize, subviews: Subviews, cache: inout ()) -> CGSize {
        let rows = rows(subviews, width: proposal.width ?? .infinity)
        let width = rows.map(\.width).max() ?? 0
        let height = rows.reduce(0) { $0 + $1.height }
        return CGSize(width: proposal.width ?? width, height: height)
    }

    func placeSubviews(in bounds: CGRect, proposal: ProposedViewSize, subviews: Subviews, cache: inout ()) {
        let rows = rows(subviews, width: bounds.width)
        var y = bounds.midY - rows.reduce(0) { $0 + $1.height } / 2
        for row in rows {
            var x = bounds.midX - row.width / 2
            for index in row.indices {
                let size = subviews[index].sizeThatFits(.unspecified)
                subviews[index].place(at: CGPoint(x: x, y: y + row.height / 2), anchor: .leading, proposal: .unspecified)
                x += size.width + spacing
            }
            y += row.height
        }
    }

    private func rows(_ subviews: Subviews, width: CGFloat) -> [(indices: [Int], width: CGFloat, height: CGFloat)] {
        var rows: [(indices: [Int], width: CGFloat, height: CGFloat)] = []
        for index in subviews.indices {
            let size = subviews[index].sizeThatFits(.unspecified)
            if let last = rows.last, !last.indices.isEmpty, last.width + spacing + size.width <= width {
                rows[rows.count - 1].indices.append(index)
                rows[rows.count - 1].width += spacing + size.width
                rows[rows.count - 1].height = max(last.height, size.height)
            } else {
                rows.append(([index], size.width, size.height))
            }
        }
        return rows
    }
}
