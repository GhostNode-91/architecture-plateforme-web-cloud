#!/bin/sh
set -eu

demo_dir=$(mktemp -d)
trap 'rm -rf -- "$demo_dir"' EXIT

sqlite3 -bail "$demo_dir/source.db" <<'SQL'
CREATE TABLE media (id INTEGER PRIMARY KEY, title TEXT NOT NULL);
INSERT INTO media (title) VALUES ('Demo clip');
SQL

sqlite3 -bail "$demo_dir/source.db" ".backup '$demo_dir/snapshot.db'"
sqlite3 -bail "$demo_dir/restored.db" ".restore '$demo_dir/snapshot.db'"

integrity=$(sqlite3 -readonly "$demo_dir/restored.db" 'PRAGMA integrity_check;')
title=$(sqlite3 -readonly "$demo_dir/restored.db" 'SELECT title FROM media WHERE id = 1;')
test "$integrity" = ok
test "$title" = 'Demo clip'
printf 'Integrity: %s\nRestored media: %s\n' "$integrity" "$title"
