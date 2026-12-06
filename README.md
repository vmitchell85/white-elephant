# White Elephant

A gift exchange app for one party night.

- `/host`: the host's control panel. Add players, draw numbers, record opened gifts and steals, run the final swap, and undo mistakes.
- `/join`: guests scan the QR code, enter their name, and see their number and how many turns until theirs.
- `/display`: the TV screen in a browser. The Apple TV app in [`tvos/`](tvos) shows the same screen.

House rules, built in: a gift locks after 3 steals, nobody can steal straight back the gift just taken from them, a steal gives the victim the next turn, and player #1 gets a final swap at the end.

Built with Laravel, Laravel Reverb (live updates), and MySQL. See [DEPLOY.md](DEPLOY.md) for Coolify deployment, the Apple TV app, and local development.
