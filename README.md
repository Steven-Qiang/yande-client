# yande-client

[English](README.md) | [简体中文](README.zh-CN.md)

Get post, tag and tag-search data from [yande.re](https://yande.re).

Data comes from the official yande.re JSON API (`/post.json`, `/tag.json`). Zero third-party dependencies.

Two implementations with an identical response shape:

| Package | Location | Install |
| --- | --- | --- |
| PHP 7.4 - 8.4 | repository root | `composer require steven-qiang/yande-client` |
| Node 18+ | `js/` | `npm install yande-client` |

## PHP

### Requirements

- PHP >= 7.4
- Extensions: `json`, `openssl`
- Network access to yande.re

TLS verification is always on and cannot be disabled.

### Install

```bash
composer require steven-qiang/yande-client
```

### Usage

```php
require 'vendor/autoload.php';

$yande = new StevenQiang\Yande\Yande();

$list = $yande->index(1);                        // front page, page 1
$list = $yande->tag('cat', 1);                   // posts for a tag
$list = $yande->searchTag('miku', 'count', 0);   // tag search
```

Proxy and timeout:

```php
$yande = new StevenQiang\Yande\Yande([
    'proxy' => 'http://127.0.0.1:7897',
    'timeout' => 20,
]);
```

### Run as an HTTP endpoint

```bash
php -S 127.0.0.1:8000
```

```
http://127.0.0.1:8000/example.php?page=1
http://127.0.0.1:8000/example.php?do=tag&tag=cat&page=1
http://127.0.0.1:8000/example.php?do=searchTag&keyword=miku&order=count&type=0
```

Invalid arguments return 400, upstream failures return 502, everything else returns 500.

## npm

### Install

```bash
npm install yande-client
```

### Usage

```js
import { YandeClient } from 'yande-client';

const client = new YandeClient();

const latest = await client.index(1);
const tagged = await client.tag('cat', 1);
const found = await client.searchTag('miku', 'count', 0);
```

Invalid arguments throw `TypeError`; request or parse failures throw `YandeError` with an optional `statusCode`.

See [js/README.md](js/README.md) for details.

## Response shape

```json
{
  "message": "",
  "data": [
    {
      "id": "1273284",
      "show": "https://yande.re/post/show/1273284",
      "alt": "Rating: Safe Score: 22 Tags: asian_clothes ... User: moonian",
      "thumb": "https://assets.yande.re/data/preview/cf/15/cf15....jpg",
      "large": "https://files.yande.re/image/cf15..../yande.re%201273284.jpg"
    }
  ]
}
```

- `message` is empty on success and `"no data"` when nothing matched
- `thumb` comes from `preview_url`, `large` from `file_url`
- `alt` is assembled from `rating` / `score` / `tags` / `author`

## Methods

| Method | Parameters | Returns |
| --- | --- | --- |
| `index(page = 1, limit = 40)` | `page` below 1 is clamped; `limit` capped at 100 | post list |
| `tag(tag, page = 1, limit = 40)` | `tag` must not be empty | post list |
| `searchTag(keyword, order = 'name', type = 0, limit = 40)` | `order`: `name` / `count` / `date`; `type`: `0` General, `1` Artist, `3` Copyright, `4` Character, `5` Circle, `6` Faults | tag list |

## Test

```bash
# PHP unit test
php tests/run.php

# PHP integration test, real requests to yande.re
php tests/integration.php
YANDE_PROXY=http://127.0.0.1:7897 php tests/integration.php

# npm package
cd js && npm test
```

## Layout

```
.
├── src/                    PHP sources
├── tests/                  PHP tests and shared fixtures
├── example.php             HTTP endpoint example
├── composer.json
└── js/                     npm package
    ├── src/                TypeScript sources
    ├── test/
    └── package.json
```

## Limitations

- Relies on yande.re response fields; `alt` assembly needs updating if they change
- Read-only, no image download support
- Rate limited; frequent requests return non-2xx

## Release

Releases are automated by GitHub Actions (`.github/workflows/release.yml`):

- npm: semantic-release publishes the `js/` package on every push to `master`, following Conventional Commits
- PHP: Packagist reads this repository; the tags created by the release job become package versions

## License

MIT, see [LICENSE](LICENSE).
