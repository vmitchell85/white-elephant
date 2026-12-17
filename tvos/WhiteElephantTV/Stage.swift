import SwiftUI

/// The web app's game-show palette (`resources/css/app.css`).
extension Color {
    static let pine = Color(hex: 0x0B1611)
    static let cream = Color(hex: 0xF3EDE2)
    static let snow = Color(hex: 0xFFFAF0)
    static let cranberry = Color(hex: 0xC93A48)
    static let cranberry400 = Color(hex: 0xE0606C)
    static let cranberry600 = Color(hex: 0xA92C3A)
    static let gold = Color(hex: 0xE4B65C)
    static let gold300 = Color(hex: 0xF2D595)
    static let holly400 = Color(hex: 0x1F8A4E)
    static let holly500 = Color(hex: 0x1D7A46)
    static let holly600 = Color(hex: 0x16683A)

    init(hex: UInt32) {
        self.init(red: Double(hex >> 16 & 0xFF) / 255, green: Double(hex >> 8 & 0xFF) / 255, blue: Double(hex & 0xFF) / 255)
    }
}

extension Font {
    /// Lilita One, the game-show heading font. It has one weight.
    static func display(_ size: CGFloat) -> Font {
        .custom("LilitaOne", fixedSize: size)
    }
}

/// Text filled in `color`, outlined in pine ink with a hard drop shadow, like
/// the web's `text-stroke-*` headings.
struct InkText: View {
    let text: String
    let font: Font
    var color: Color = .snow
    var stroke: CGFloat
    var shadow: CGFloat

    init(_ text: String, font: Font, color: Color = .snow, stroke: CGFloat, shadow: CGFloat) {
        self.text = text
        self.font = font
        self.color = color
        self.stroke = stroke
        self.shadow = shadow
    }

    var body: some View {
        ZStack {
            // SwiftUI can't stroke text, so copies of it ring the fill.
            ForEach(0..<16, id: \.self) { step in
                let angle = Double(step) / 16 * 2 * .pi
                Text(text).foregroundStyle(Color.pine).offset(x: cos(angle) * stroke, y: sin(angle) * stroke)
            }
            Text(text).foregroundStyle(color)
        }
        .font(font)
        .compositingGroup()
        .shadow(color: .pine, radius: 0, x: shadow, y: shadow)
    }
}

extension View {
    /// A card outlined in pine ink with a hard drop shadow, like the web's cards.
    func inkCard(_ fill: Color = .cream, radius: CGFloat = 24, border: CGFloat = 5, shadow: CGFloat = 9) -> some View {
        background {
            RoundedRectangle(cornerRadius: radius)
                .fill(fill)
                .overlay(RoundedRectangle(cornerRadius: radius).strokeBorder(Color.pine, lineWidth: border))
                .background(RoundedRectangle(cornerRadius: radius).fill(Color.pine).offset(x: shadow, y: shadow))
        }
    }
}

/// The game-show stage behind everything, like the web's `partials/stage`: a
/// holly-green sunburst with a gold glow, a string of lights along the top,
/// and falling snow.
struct StageView: View {
    /// Height of the string of lights; content starts below it.
    static let lightsHeight: CGFloat = 70

    var body: some View {
        ZStack(alignment: .top) {
            Canvas { context, size in
                let center = CGPoint(x: size.width * 0.5, y: size.height * 0.2)
                let reach = hypot(size.width, size.height) * 2
                context.fill(Path(CGRect(origin: .zero, size: size)), with: .color(.holly600))
                // 24 rays of 15°, alternating light and dark, starting 3° past the top as in CSS.
                for ray in stride(from: 0, to: 24, by: 1) {
                    let start = Angle.degrees(-90 + 3 + Double(ray) * 15)
                    var wedge = Path()
                    wedge.move(to: center)
                    wedge.addArc(center: center, radius: reach, startAngle: start, endAngle: start + .degrees(7.5), clockwise: false)
                    wedge.closeSubpath()
                    context.fill(wedge, with: .color(.holly400))
                }
                let farthestCorner = hypot(max(center.x, size.width - center.x), max(center.y, size.height - center.y))
                context.fill(Path(CGRect(origin: .zero, size: size)), with: .radialGradient(
                    Gradient(colors: [Color.gold.opacity(0.3), .clear]), center: center, startRadius: 0, endRadius: farthestCorner * 0.45))
            }
            SnowView()
            LightsView().frame(height: Self.lightsHeight)
        }
        .ignoresSafeArea()
        .allowsHitTesting(false)
    }
}

/// A wire of swags with a bulb in each, repeating red, gold, white every 555 points.
private struct LightsView: View {
    var body: some View {
        Canvas { context, size in
            let tile: CGFloat = 555
            let bulbs: [Color] = [.cranberry, .gold, .snow]
            var x: CGFloat = -20
            while x < size.width {
                var wire = Path()
                wire.move(to: CGPoint(x: x, y: 10))
                for swag in 0..<3 {
                    let left = x + CGFloat(swag) * 185
                    wire.addQuadCurve(to: CGPoint(x: left + 185, y: 10), control: CGPoint(x: left + 92.5, y: 50))
                }
                context.stroke(wire, with: .color(.pine), lineWidth: 3)
                for (index, color) in bulbs.enumerated() {
                    let middle = x + 92.5 + CGFloat(index) * 185
                    context.fill(Path(roundedRect: CGRect(x: middle - 5, y: 27, width: 10, height: 9), cornerRadius: 2), with: .color(.pine))
                    let bulb = Path(ellipseIn: CGRect(x: middle - 8, y: 34, width: 16, height: 24))
                    context.fill(bulb, with: .color(color))
                    context.stroke(bulb, with: .color(.pine), lineWidth: 2.5)
                }
                x += tile
            }
        }
    }
}

/// Snow falling behind everything. Each flake's position is a function of
/// time, so the view keeps no state.
private struct SnowView: View {
    private struct Flake {
        let x, y, radius, speed, phase: Double
    }

    private static let flakes: [Flake] = (0..<160).map { _ in
        Flake(x: .random(in: 0...1), y: .random(in: 0...1), radius: .random(in: 1.5...5),
              speed: .random(in: 0.02...0.07), phase: .random(in: 0...(2 * .pi)))
    }

    var body: some View {
        TimelineView(.animation) { timeline in
            let time = timeline.date.timeIntervalSinceReferenceDate
            Canvas { context, size in
                for flake in Self.flakes {
                    let fall = flake.speed * (0.5 + flake.radius / 4)
                    let y = (flake.y + time * fall).truncatingRemainder(dividingBy: 1.04) - 0.02
                    let x = flake.x + sin(time + flake.phase) * 0.01
                    let rect = CGRect(x: x * size.width - flake.radius, y: y * size.height - flake.radius,
                                      width: flake.radius * 2, height: flake.radius * 2)
                    context.fill(Path(ellipseIn: rect), with: .color(.white.opacity(0.8)))
                }
            }
        }
    }
}
