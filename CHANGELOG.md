# Changelog

## 2.0.0 (2026-12-04)

- Every resource is its own module: PHP exposes one class of static methods per resource (`Posts::index()`, `Tags::search()`, …), the npm package exports one module of pure functions per resource (`yande-client/posts`, `yande-client/tags`, …)
- No client instance and no shared class state; connection settings live in `Config::configure()` and `configure()`, and every npm function also takes a per-call options argument
- PHP defaults to the stream transport, which reads the system certificate store, so no CA bundle has to be configured; curl is used automatically when the stream transport hits a certificate error, and either can be forced with the `transport` setting
- Full read API coverage: artists, comments, pools, wiki, notes, users, forum and favorites, in addition to posts and tags
- `posts()` supports the v2 API (`apiVersion: 2`), which also carries tag types and pool membership
- Post results carry `sample`, `jpeg`, `rating`, `score`, `tags`, `width`, `height`, `fileSize`, `fileExt`, `source`, `author`, `createdAt`, `parentId` and `hasChildren`
- `search()` accepts every tag type (`General` / `Artist` / `Copyright` / `Character` / `Circle` / `Faults`) and filters client side
- A missing record makes yande.re answer with an HTML page; that case raises `YandeException` in PHP and `YandeError` in JS instead of failing inside the JSON decoder

## 1.0.0 (2026-12-04)

- First release of `yande-client`, built on the official yande.re JSON API (`/post.json`, `/tag.json`)
- PHP 7.4 - 8.4 and Node 18+ implementations with an identical response shape
- Zero third-party dependencies
- Unit and integration tests, GitHub Actions CI and automated releases
