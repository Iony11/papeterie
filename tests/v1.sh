#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://localhost:8000}"
BASE="${BASE_URL%/}/api/v1"
TMP_DIR="${TMPDIR:-/tmp}/papeterie-api-v1"
mkdir -p "$TMP_DIR"

request() {
    local name="$1"
    local url="$2"
    shift 2
    curl -sS -D "$TMP_DIR/$name.headers" -o "$TMP_DIR/$name.json" \
        -w '%{http_code}' "$@" "$url" > "$TMP_DIR/$name.status"
}

expect_status() {
    local name="$1"
    local expected="$2"
    local actual
    actual="$(cat "$TMP_DIR/$name.status")"
    if [[ "$actual" != "$expected" ]]; then
        echo "$name: statut attendu $expected, reçu $actual" >&2
        exit 1
    fi
}

expect_json() {
    php -r '
        $raw = file_get_contents($argv[1]);
        $data = json_decode($raw, true);
        $kind = $argv[2];
        $valid = json_last_error() === JSON_ERROR_NONE;
        if ($kind === "list") {
            $valid = $valid && is_array($data) && (ltrim($raw)[0] ?? "") === "[";
        } elseif ($kind === "item") {
            $valid = $valid && is_array($data)
                && isset($data["id"], $data["name"], $data["email"], $data["phone"]);
        } elseif ($kind === "error") {
            $valid = $valid && isset($data["erreur"]) && is_string($data["erreur"]);
        }
        if (!$valid) {
            fwrite(STDERR, "Format JSON v1 invalide: $kind\n");
            exit(1);
        }
    ' "$TMP_DIR/$1.json" "$2"
}

expect_name() {
    php -r '
        $data = json_decode(file_get_contents($argv[1]), true);
        if (json_last_error() !== JSON_ERROR_NONE || ($data["name"] ?? null) !== $argv[2]) {
            fwrite(STDERR, "Le nom du client retourné ne correspond pas.\n");
            exit(1);
        }
    ' "$TMP_DIR/$1.json" "$2"
}

assert_deprecation_headers() {
    local headers="$TMP_DIR/$1.headers"
    grep -qi '^Deprecation: true' "$headers"
    grep -qi '^Sunset: Wed, 30 Jun 2027 23:59:59 GMT' "$headers"
    grep -qi '^Link: </api/v2/clients>; rel="successor-version"' "$headers"
}

assert_json_content_type() {
    grep -qi '^Content-Type: application/json' "$TMP_DIR/$1.headers"
}

run_id="$$"
request list "$BASE/clients"
expect_status list 200
expect_json list list
assert_deprecation_headers list
assert_json_content_type list

request missing "$BASE/clients/999999"
expect_status missing 404
expect_json missing error
assert_deprecation_headers missing
assert_json_content_type missing

request created "$BASE/clients" -X POST -H 'Content-Type: application/json' \
    -d "{\"name\":\"Test API v1 $run_id\",\"email\":\"api-v1-$run_id@example.test\",\"phone\":\"0341234567\",\"city\":\"TestV1-$run_id\"}"
expect_status created 201
expect_json created item
expect_name created "Test API v1 $run_id"
assert_deprecation_headers created
assert_json_content_type created
id="$(php -r '$data = json_decode(file_get_contents($argv[1]), true); echo $data["id"] ?? "";' "$TMP_DIR/created.json")"
if [[ ! "$id" =~ ^[0-9]+$ ]]; then
    echo "La création v1 n'a pas renvoyé un identifiant valide." >&2
    exit 1
fi
location="$(awk 'tolower($1) == "location:" { gsub("\r", ""); print $2 }' "$TMP_DIR/created.headers")"
if [[ "$location" != "/api/v1/clients/$id" ]]; then
    echo "En-tête Location v1 incorrect: $location" >&2
    exit 1
fi

request item "$BASE/clients/$id"
expect_status item 200
expect_json item item
assert_deprecation_headers item
assert_json_content_type item

request validation "$BASE/clients" -X POST -H 'Content-Type: application/json' \
    -d '{"name":"","email":"incorrect","phone":"x"}'
expect_status validation 400
expect_json validation error
assert_deprecation_headers validation
assert_json_content_type validation

request updated "$BASE/clients/$id" -X PUT -H 'Content-Type: application/json' \
    -d "{\"name\":\"Test API v1 modifie $run_id\",\"email\":\"api-v1-$run_id@example.test\",\"phone\":\"0341234568\",\"city\":\"TestV1-$run_id\"}"
expect_status updated 200
expect_json updated item
expect_name updated "Test API v1 modifie $run_id"
assert_deprecation_headers updated
assert_json_content_type updated

request deleted "$BASE/clients/$id" -X DELETE
expect_status deleted 204
if [[ -s "$TMP_DIR/deleted.json" ]]; then
    echo "La suppression v1 204 ne doit pas avoir de corps." >&2
    exit 1
fi
assert_deprecation_headers deleted

request delete-missing "$BASE/clients/999999" -X DELETE
expect_status delete-missing 404
expect_json delete-missing error
assert_deprecation_headers delete-missing
assert_json_content_type delete-missing

echo "Tests v1 réussis : 8 appels. Réponses et en-têtes enregistrés dans $TMP_DIR."
