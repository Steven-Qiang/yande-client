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

Each resource is a module of pure functions, imported on its own:

```js
import { index, tag } from 'yande-client/posts';
import { search } from 'yande-client/tags';

const latest = await index(1); // first page of the front page
const tagged = await tag('cat', 1); // first page of a tag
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

configure({
  endpoint: 'https://yande.re', // API base URL
  timeout: 20000, // per-request timeout in ms
});
```

Every function also accepts an optional trailing options object when a single call needs different settings:

```js
await index(1, 40, { timeout: 30000 });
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

- `message` is empty on success
- `thumb` comes from the API `preview_url`, `large` from `file_url`
- `alt` is assembled from `rating` / `score` / `tags` / `author`

## Modules

Every function resolves to `Result<T>` — `{ message, data }`.

| Module                   | Functions                                                                      |
| ------------------------ | ------------------------------------------------------------------------------ |
| `yande-client/posts`     | `index(page, limit)`, `tag(tag, page, limit)`, `get(id)`, `list(options)`      |
| `yande-client/tags`      | `list(options)`, `search(keyword, order, type, limit)`, `related(tags, type?)` |
| `yande-client/artists`   | `list(options)`                                                                |
| `yande-client/comments`  | `list(postId)`                                                                 |
| `yande-client/pools`     | `list(options)`, `get(id, page)`                                               |
| `yande-client/wiki`      | `list(options)`                                                                |
| `yande-client/notes`     | `list(postId)`, `search(query)`, `history(options)`                            |
| `yande-client/users`     | `list(options)`                                                                |
| `yande-client/threads`   | `list(parentId?)`                                                              |
| `yande-client/favorites` | `list(postId)`                                                                 |

`posts.list()` accepts every meta tag the site supports (`rating:s`, `order:score`, `id:1..100`, …). With `apiVersion: 2` it resolves to the v2 payload `{ posts, pool_posts, pools, tags }`.

Write endpoints (`post/create`, `tag/update`, …) are not wrapped: they need a logged in session.

Invalid arguments throw `TypeError`; request or parse failures throw `YandeError` with an optional `statusCode`.

The full parameter list is documented in the [repository README](../README.md#methods).

## Test

```bash
npm test
```

## License

MIT
