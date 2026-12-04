# yande-client

[English](README.md) | [简体中文](README.zh-CN.md)

Client for the [yande.re](https://yande.re) image board API: posts, tag posts and tag search.

Zero runtime dependencies, ships as ESM with TypeScript types. Requires Node 18+.

The PHP implementation of the same API lives in the repository root.

## Install

```bash
npm install yande-client
```

## Usage

```js
import { YandeClient } from 'yande-client';

const client = new YandeClient();

const latest = await client.index(1);           // first page of the front page
const tagged = await client.tag('cat', 1);      // first page of a tag
const found = await client.searchTag('miku', 'count', 0);
```

Options:

```js
const client = new YandeClient({
    endpoint: 'https://yande.re',   // API base URL
    timeout: 20000,                 // per-request timeout in ms
});
```

## Response shape

The same shape the PHP package returns, so both languages stay interchangeable:

```json
{
  "message": "",
  "data": [
    {
      "id": "1273284",
      "show": "https://yande.re/post/show/1273284",
      "alt": "Rating: Safe Score: 22 Tags: ... User: moonian",
      "thumb": "https://assets.yande.re/data/preview/...jpg",
      "large": "https://files.yande.re/image/...jpg"
    }
  ]
}
```

- `message` is empty on success and `"no data"` when nothing matched
- `thumb` comes from the API `preview_url`, `large` from `file_url`
- `alt` is assembled from `rating` / `score` / `tags` / `author`

## API

| Method | Params | Returns |
| --- | --- | --- |
| `index(page = 1, limit = 40)` | `page` < 1 is clamped to 1, `limit` max 100 | `ListResult<Post>` |
| `tag(tag, page = 1, limit = 40)` | `tag` must not be empty | `ListResult<Post>` |
| `searchTag(keyword, order = 'name', type = 0, limit = 40)` | `order`: `name` / `count` / `date`; `type`: `0` General, `1` Artist, `3` Copyright, `4` Character, `5` Circle, `6` Faults | `ListResult<Tag>` |

Invalid arguments throw `TypeError`; request or parse failures throw `YandeError` with an optional `statusCode`.

## Test

```bash
npm test
```

## License

MIT
