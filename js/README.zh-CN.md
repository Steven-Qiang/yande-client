# yande-client

[English](README.md) | [简体中文](README.zh-CN.md)

[yande.re](https://yande.re) 图片站接口客户端：图片、tag 图片与标签搜索。

零运行时依赖，ESM 输出并带 TypeScript 类型，要求 Node 18+。

同一套接口的 PHP 实现在仓库根目录。

## 安装

```bash
npm install yande-client
```

## 用法

每个资源是一个纯函数模块，按需单独导入：

```js
import { index, tag } from 'yande-client/posts';
import { search } from 'yande-client/tags';

const latest = await index(1); // 首页第 1 页
const tagged = await tag('cat', 1); // 某个 tag 的第 1 页
const found = await search('miku', 'count', 0);
```

也可以从包根一次性导入：

```js
import { posts, tags } from 'yande-client';

await posts.index(1);
await tags.search('miku', 'count', 0);
```

连接参数默认指向 yande.re、超时 20 秒，可改动一次：

```js
import { configure } from 'yande-client';

configure({
  endpoint: 'https://yande.re', // 接口根地址
  timeout: 20000, // 单次请求超时毫秒数
});
```

单个调用需要不同设置时，每个函数还接受可选的尾参：

```js
await index(1, 40, { timeout: 30000 });
```

## 返回结构

与 PHP 包完全一致，两种语言可以互换：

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

- `message` 成功时为空字符串
- `thumb` 来自接口的 `preview_url`，`large` 来自 `file_url`
- `alt` 由 `rating` / `score` / `tags` / `author` 组装

## 模块

所有函数返回 `Result<T>`，即 `{ message, data }`。

| 模块                     | 函数                                                                           |
| ------------------------ | ------------------------------------------------------------------------------ |
| `yande-client/posts`     | `index(page, limit)`、`tag(tag, page, limit)`、`get(id)`、`list(options)`      |
| `yande-client/tags`      | `list(options)`、`search(keyword, order, type, limit)`、`related(tags, type?)` |
| `yande-client/artists`   | `list(options)`                                                                |
| `yande-client/comments`  | `list(postId)`                                                                 |
| `yande-client/pools`     | `list(options)`、`get(id, page)`                                               |
| `yande-client/wiki`      | `list(options)`                                                                |
| `yande-client/notes`     | `list(postId)`、`search(query)`、`history(options)`                            |
| `yande-client/users`     | `list(options)`                                                                |
| `yande-client/threads`   | `list(parentId?)`                                                              |
| `yande-client/favorites` | `list(postId)`                                                                 |

`posts.list()` 支持网站的全部 meta tag（`rating:s`、`order:score`、`id:1..100` 等）。传 `apiVersion: 2` 返回 v2 结构 `{ posts, pool_posts, pools, tags }`。

写接口（`post/create`、`tag/update` 等）没有封装：它们需要登录态。

参数非法抛 `TypeError`；请求或解析失败抛 `YandeError`，带可选 `statusCode`。

完整参数见[仓库根 README](../README.zh-CN.md#方法)。

## 测试

```bash
npm test
```

## 许可证

MIT
