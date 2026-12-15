#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://localhost:8000}"
BASE="${BASE_URL%/}/api/v2"
TMP_DIR="${TMPDIR:-/tmp}/papeterie-api-v2"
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
            $valid = $valid && isset($data["data"], $data["meta"])
                && is_array($data["data"]) && is_array($data["meta"])
                && isset($data["meta"]["page"], $data["meta"]["limite"], $data["meta"]["total"]);
        } elseif ($kind === "item") {
            $valid = $valid && is_array($data)
                && isset($data["id"], $data["name"], $data["email"], $data["telephone"])
                && array_key_exists("createdAt", $data) && array_key_exists("updatedAt", $data)
                && !array_key_exists("phone", $data);
        } elseif ($kind === "error") {
            $valid = $valid && isset($data["erreur"]["code"], $data["erreur"]["message"], $data["erreur"]["champs"]);
        }
        if (!$valid) {
            fwrite(STDERR, "Format JSON v2 invalide: $kind\n");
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

assert_no_deprecation_headers() {
    if grep -qiE '^(Deprecation|Sunset|Link):' "$TMP_DIR/$1.headers"; then
        echo "La réponse v2 ne doit pas porter les en-têtes de dépréciation v1." >&2
        exit 1
    fi
}

assert_json_content_type() {
    grep -qi '^Content-Type: application/json' "$TMP_DIR/$1.headers"
}

run_id="$$"
city="TestV2-$run_id"
request list "$BASE/clients?page=1&limite=5"
expect_status list 200
expect_json list list
assert_no_deprecation_headers list
assert_json_content_type list

request missing "$BASE/clients/999999"
expect_status missing 404
expect_json missing error
assert_no_deprecation_headers missing
assert_json_content_type missing

request created "$BASE/clients" -X POST -H 'Content-Type: application/json' \
    -d "{\"name\":\"Test API v2 $run_id\",\"email\":\"api-v2-$run_id@example.test\",\"phone\":\"0341234567\",\"city\":\"$city\"}"
expect_status created 201
expect_json created item
expect_name created "Test API v2 $run_id"
assert_no_deprecation_headers created
assert_json_content_type created
id="$(php -r '$data = json_decode(file_get_contents($argv[1]), true); echo $data["id"] ?? "";' "$TMP_DIR/created.json")"
if [[ ! "$id" =~ ^[0-9]+$ ]]; then
    echo "La création v2 n'a pas renvoyé un identifiant valide." >&2
    exit 1
fi
location="$(awk 'tolower($1) == "location:" { gsub("\r", ""); print $2 }' "$TMP_DIR/created.headers")"
if [[ "$location" != "/api/v2/clients/$id" ]]; then
    echo "En-tête Location v2 incorrect: $location" >&2
    exit 1
fi

request filter "$BASE/clients?page=1&limite=5&city=$city"
expect_status filter 200
expect_json filter list
assert_no_deprecation_headers filter
assert_json_content_type filter
php -r '
    $data = json_decode(file_get_contents($argv[1]), true);
    if (json_last_error() !== JSON_ERROR_NONE || $data["meta"]["total"] !== 1
        || count($data["data"]) !== 1 || ($data["data"][0]["city"] ?? null) !== $argv[2]) {
        fwrite(STDERR, "Le filtre v2 ne retrouve pas le client créé.\n");
        exit(1);
    }
' "$TMP_DIR/filter.json" "$city"

request item "$BASE/clients/$id"
expect_status item 200
expect_json item item
assert_no_deprecation_headers item
assert_json_content_type item

request validation "$BASE/clients" -X POST -H 'Content-Type: application/json' \
    -d '{"name":"","email":"incorrect","phone":"x"}'
expect_status validation 400
expect_json validation error
assert_no_deprecation_headers validation
assert_json_content_type validation

request updated "$BASE/clients/$id" -X PUT -H 'Content-Type: application/json' \
    -d "{\"name\":\"Test API v2 modifie $run_id\",\"email\":\"api-v2-$run_id@example.test\",\"phone\":\"0341234568\",\"city\":\"$city\"}"
expect_status updated 200
expect_json updated item
expect_name updated "Test API v2 modifie $run_id"
assert_no_deprecation_headers updated
assert_json_content_type updated

request deleted "$BASE/clients/$id" -X DELETE
expect_status deleted 204
if [[ -s "$TMP_DIR/deleted.json" ]]; then
    echo "La suppression v2 204 ne doit pas avoir de corps." >&2
    exit 1
fi
assert_no_deprecation_headers deleted

request delete-missing "$BASE/clients/999999" -X DELETE
expect_status delete-missing 404
expect_json delete-missing error
assert_no_deprecation_headers delete-missing
assert_json_content_type delete-missing

echo "Tests v2 réussis : 9 appels. Réponses et en-têtes enregistrés dans $TMP_DIR."
