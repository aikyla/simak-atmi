# Activity log retention

Activity logs older than two calendar months are permanently deleted every day at
00:00 Asia/Jakarta by the `activity-logs:prune` scheduled command. The command
can also be run manually with:

```sh
php artisan activity-logs:prune
```

Laravel's scheduler must be invoked once per minute on the server:

```cron
* * * * * cd /path/to/simak-atmi && php artisan schedule:run >> /dev/null 2>&1
```

For local development on Windows, run `php artisan schedule:work` while the
application is running.

Legacy transaction descriptions using the old bullet-separated format are
converted to the readable sentence format when displayed. Stored descriptions
are not rewritten.
