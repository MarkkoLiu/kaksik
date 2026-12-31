# Railway counter

Railway deploys this repository's `main` branch. Changes to `agent.md` trigger a new deployment.

The `railway_counter.py` service serves `/agent.md` and counts requests by day and broad client type. It stores counts in the Railway volume mounted at `/data`. The `/stats` and `/stats.php` routes require HTTP Basic authentication: username `kaksik` and the password supplied in the `STATS_TOKEN` environment variable. Do not commit the password.

The counter stores request totals, not unique visitors. The old Zone statistics are separate and are not imported automatically.
