# yande-client

[English](README.md) | [简体中文](README.zh-CN.md)

[![CI](https://img.shields.io/github/actions/workflow/status/Steven-Qiang/yande-client/ci.yml?branch=master&label=CI)](https://github.com/Steven-Qiang/yande-client/actions/workflows/ci.yml)
[![npm](https://img.shields.io/npm/v/yande-client?logo=npm)](https://www.npmjs.com/package/yande-client)
[![Packagist](https://img.shields.io/packagist/v/steven-qiang/yande-client?logo=packagist)](https://packagist.org/packages/steven-qiang/yande-client)
[![License](https://img.shields.io/github/license/Steven-Qiang/yande-client)](LICENSE)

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

Each resource is its own class of static methods, so there is no client instance to carry around:

```php
require 'vendor/autoload.php';

use StevenQiang\Yande\Api\Posts;
use StevenQiang\Yande\Api\Tags;

$list = Posts::index(1);                    // front page, page 1
$list = Posts::tag('cat', 1);               // posts for a tag
$list = Tags::search('miku', 'count', 0);   // tag search
```

Connection settings are set once:

```php
use StevenQiang\Yande\Config;

Config::configure([
    'proxy' => 'http://127.0.0.1:7897',
    'timeout' => 20,
]);
```

The default `transport` is `auto`: PHP streams read the system certificate store, so no CA bundle is needed. Set `transport` to `curl` or `stream` to force one, and pass `ca_bundle` only when that transport needs a specific file.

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

Every resource is a module of pure functions, so only what you use gets imported:

```js
import { index, tag } from 'yande-client/posts';
import { search } from 'yande-client/tags';

const latest = await index(1);
const tagged = await tag('cat', 1);
const found = await search('miku', 'count', 0);
```

The whole set is also available from the package root:

```js
import { posts, tags } from 'yande-client';

await posts.index(1);
await tags.search('miku', 'count', 0);
```

Connection settings default to yande.re with a 20 second timeout and can be changed once:

```js
import { configure } from 'yande-client';

configure({ timeout: 30000 });
```

Invalid arguments throw `TypeError`; request or parse failures throw `YandeError` with an optional `statusCode`.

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

- `message` is empty on success
- `thumb` comes from `preview_url`, `large` from `file_url`
- `alt` is assembled from `rating` / `score` / `tags` / `author`

## Methods

### Posts

Class `StevenQiang\Yande\Api\Posts`, module `yande-client/posts`.

| Method | Parameters | Returns |
| --- | --- | --- |
| `index(page = 1, limit = 40)` | front page posts | `Post[]` |
| `tag(tag, page = 1, limit = 40)` | posts for a tag | `Post[]` |
| `get(id)` | single post, `null` when missing | `Post \| null` |
| `list(options)` | `tags`, `page`, `limit`, `apiVersion`, `includeTags`, `includePools` | `Post[]` or the v2 shape |

`list()` accepts every meta tag the web site supports, for example `rating:s`, `order:score`, `id:1..100`, `holds:false`.

`apiVersion: 2` returns the v2 payload `{ posts, pool_posts, pools, tags }`, where `tags` maps a tag name to its type.

### Tags

Class `StevenQiang\Yande\Api\Tags`, module `yande-client/tags`.

| Method | Parameters | Returns |
| --- | --- | --- |
| `list(options)` | `limit`, `page`, `order`, `id`, `afterId`, `name`, `namePattern` | `Tag[]` |
| `search(keyword, order = 'name', type = 0, limit = 40)` | `order`: `name` / `count` / `date`; `type`: `0` General, `1` Artist, `3` Copyright, `4` Character, `5` Circle, `6` Faults | `Tag[]` |
| `related(tags, type?)` | `tags` string or array; `type`: `general` / `artist` / `copyright` / `character` | `map` |

### Artists

Class `StevenQiang\Yande\Api\Artists`, module `yande-client/artists`.

| Method | Parameters | Returns |
| --- | --- | --- |
| `list(options)` | `name`, `order` (`date` / `name`), `page` | `Artist[]` |

### Comments

Class `StevenQiang\Yande\Api\Comments`, module `yande-client/comments`.

| Method | Parameters | Returns |
| --- | --- | --- |
| `list(postId)` | comments of a post | `Comment[]` |

### Pools

Class `StevenQiang\Yande\Api\Pools`, module `yande-client/pools`.

| Method | Parameters | Returns |
| --- | --- | --- |
| `list(options)` | `query`, `page` | `Pool[]` |
| `get(id, page = 1)` | pool with its posts | `PoolDetail` |

### Wiki

Class `StevenQiang\Yande\Api\Wiki`, module `yande-client/wiki`.

| Method | Parameters | Returns |
| --- | --- | --- |
| `list(options)` | `order` (`title` / `date`), `limit`, `page`, `query` | `WikiPage[]` |

### Notes

Class `StevenQiang\Yande\Api\Notes`, module `yande-client/notes`.

| Method | Parameters | Returns |
| --- | --- | --- |
| `list(postId)` | notes attached to a post | `Note[]` |
| `search(query)` | search note bodies | `Note[]` |
| `history(options)` | `limit`, `page`, `postId`, `id` | `Note[]` |

### Users, forum, favorites

| Resource | Class / module | Method |
| --- | --- | --- |
| Users | `Users` / `yande-client/users` | `list(options)` with `id`, `name` |
| Forum | `Threads` / `yande-client/threads` | `list(parentId?)` |
| Favorites | `Favorites` / `yande-client/favorites` | `list(postId)` |

### Not wrapped

The write endpoints (`post/create`, `post/update`, `tag/update`, `wiki/update`, `pool/create`, …) are not implemented: they need a logged in session and are out of scope for a read-only client.

## Development

Requires PHP 7.4+ and Node 18+.

```bash
pnpm install                 # git hooks, workspace dependencies and tooling
pnpm setup:php-cs-fixer      # download the PHP CS Fixer phar

pnpm lint                    # ESLint over js/
pnpm lint:fix                # ESLint with --fix
pnpm lint:php                # PHP CS Fixer, dry run
pnpm lint:php:fix            # PHP CS Fixer, apply

php tests/run.php            # PHP unit tests, no network
php tests/integration.php    # PHP integration tests, hit yande.re
pnpm test                    # build the npm package and run its tests
```

Husky checks both languages before a commit: `pre-commit` runs lint-staged (ESLint on `js/**/*.{ts,js}`, PHP CS Fixer on `**/*.php`) and `commit-msg` runs commitlint against the Conventional Commits rules in `commitlint.config.js`.

## Layout

```
.
├── autoload.php            standalone autoloader, no composer required
├── src/
│   ├── Config.php          endpoint, timeout, proxy and CA bundle
│   ├── Request.php         GET and JSON decoding
│   ├── Support.php         constants and shared helpers
│   ├── HttpClient.php      stream based HTTP client
│   ├── YandeException.php  request failure
│   └── Api/                one class per resource, static methods
├── tests/
│   ├── fixtures/           recorded API responses
│   ├── run.php             unit tests
│   └── integration.php     integration tests
├── example.php             HTTP endpoint example
├── composer.json
└── js/                     npm package
    ├── src/
    │   ├── config.ts       configure and option resolution
    │   ├── request.ts      GET and JSON decoding
    │   ├── helpers.ts      mapping and validation helpers
    │   ├── constants.ts    limits and enum values
    │   ├── errors.ts       YandeError
    │   ├── index.ts        public exports
    │   ├── types/          one file per resource
    │   └── <resource>.ts   one module per resource, pure functions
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
