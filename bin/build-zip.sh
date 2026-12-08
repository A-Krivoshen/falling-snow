#!/usr/bin/env bash
# Build the WordPress.org package. Catalog assets stay out of the zip.
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
slug="krivoshein-falling-snow"
stage="$(mktemp -d)"

mkdir -p "$root/dist" "$stage/$slug"
rsync -a --delete --exclude-from="$root/.distignore" "$root/" "$stage/$slug/"
rm -f "$root/dist/$slug.zip"
(
	cd "$stage"
	zip -r -q "$root/dist/$slug.zip" "$slug" -x "*.DS_Store"
)
rm -rf "$stage"

php -r '
$zip = new ZipArchive();
$path = $argv[1];
$zip->open($path);
$headers = 0;
for ($i = 0; $i < $zip->numFiles; $i++) {
	$name = $zip->getNameIndex($i);
	if (substr($name, -4) === ".php" && preg_match("/Plugin Name\\s*:/", $zip->getFromIndex($i))) {
		$headers++;
		echo "header: $name\n";
	}
	if (preg_match("/\\.(po|mo)$/", $name)) {
		fwrite(STDERR, "translation file in package: $name\n");
		exit(1);
	}
}
echo "bytes: " . filesize($path) . "\n";
if ($headers !== 1) {
	fwrite(STDERR, "expected 1 plugin header, found $headers\n");
	exit(1);
}
' "$root/dist/$slug.zip"

echo "$root/dist/$slug.zip"
