# White Elephant

A gift exchange app for party nights. One server runs any number of games at once, each with its own 4-letter join code.

- `/`: the homepage. Guests type a join code; hosts name a new game and get its join code and a private host link. Anyone can create a game, and only its host link runs it.
- `/g/{code}/host`: the host's control panel, unlocked by the host link. Add players, draw numbers, record opened gifts and steals, run the final swap, and undo mistakes.
- `/g/{code}`: guests scan the QR code (or type the code on the homepage), enter their name, and see their number and how many turns until theirs.
- `/g/{code}/display`: the TV screen in a browser. The Apple TV app in [`tvos/`](tvos) shows the same screen.

Games are deleted 7 days after they're created.

House rules, built in: a gift locks after 3 steals, nobody can steal straight back the gift just taken from them, a steal gives the victim the next turn, and player #1 gets a final swap at the end.

Built with Laravel, Laravel Reverb (live updates), and MySQL. See [DEPLOY.md](DEPLOY.md) for Coolify deployment, the Apple TV app, and local development.
