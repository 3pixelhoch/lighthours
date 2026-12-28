CREATE TABLE IF NOT EXISTS lh_subscriptions (
    edit_hash CHAR(64) NOT NULL PRIMARY KEY,
    feed_hash CHAR(64) NOT NULL UNIQUE,
    settings TEXT NOT NULL,
    revision INT NOT NULL,
    created_utc DATETIME NOT NULL,
    changed_utc DATETIME NOT NULL,
    last_fetch_utc DATE NULL
);
