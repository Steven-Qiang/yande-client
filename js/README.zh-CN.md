# yande-client

[English](README.md) | [简体中文](README.zh-CN.md)

获取 [yande.re](https://yande.re) 图片板数据：首页列表、按 tag 取图、搜索 tag。

零运行时依赖，以 ESM 形式发布并自带 TypeScript 类型。需要 Node 18+。

同一套接口的 PHP 实现位于仓库根目录。

## 安装

```bash
npm install yande-client
```

## 使用

```js
import { YandeClient } from 'yande-client';

const client = new YandeClient();

const latest = await client.index(1);           // 首页第 1 页
const tagged = await client.tag('cat', 1);      // tag 下第 1 页
const found = await client.searchTag('miku', 'count', 0);
```

配置项：

```js
const client = new YandeClient({
    endpoint: 'https://yande.re',   // 接口根地址
    timeout: 20000,                 // 单次请求超时，毫秒
});
```

## 返回结构

与 PHP 包返回结构完全一致，两种语言可以互换：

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

- `message` 正常时为空字符串，无数据时为 `"no data"`
- `thumb` 取接口的 `preview_url`，`large` 取 `file_url`
- `alt` 由 `rating` / `score` / `tags` / `author` 拼接

## API

| 方法 | 参数 | 返回 |
| --- | --- | --- |
| `index(page = 1, limit = 40)` | `page` 小于 1 按 1；`limit` 上限 100 | `ListResult<Post>` |
| `tag(tag, page = 1, limit = 40)` | `tag` 不能为空 | `ListResult<Post>` |
| `searchTag(keyword, order = 'name', type = 0, limit = 40)` | `order`: `name` / `count` / `date`；`type`: `0` General, `1` Artist, `3` Copyright, `4` Character, `5` Circle, `6` Faults | `ListResult<Tag>` |

参数非法抛 `TypeError`；请求或解析失败抛 `YandeError`，带可选 `statusCode`。

## 测试

```bash
npm test
```

## 许可证

MIT
