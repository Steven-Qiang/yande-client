# yande-client

[English](README.md) | [简体中文](README.zh-CN.md)

[![CI](https://img.shields.io/github/actions/workflow/status/Steven-Qiang/yande-client/ci.yml?branch=master&label=CI)](https://github.com/Steven-Qiang/yande-client/actions/workflows/ci.yml)
[![npm](https://img.shields.io/npm/v/yande-client?logo=npm)](https://www.npmjs.com/package/yande-client)
[![Packagist](https://img.shields.io/packagist/v/steven-qiang/yande-client?logo=packagist)](https://packagist.org/packages/steven-qiang/yande-client)
[![License](https://img.shields.io/github/license/Steven-Qiang/yande-client)](LICENSE)

获取 [yande.re](https://yande.re) 的图片、标签与标签搜索数据。

数据来自 yande.re 官方 JSON 接口（`/post.json`、`/tag.json`），无第三方依赖。

两份实现，返回结构完全一致：

| 包 | 位置 | 安装 |
| --- | --- | --- |
| PHP 7.4 - 8.4 | 仓库根目录 | `composer require steven-qiang/yande-client` |
| Node 18+ | `js/` | `npm install yande-client` |

## PHP

### 环境要求

- PHP >= 7.4
- 扩展：`json`、`openssl`
- 能访问 yande.re

TLS 校验始终开启，不可关闭。

### 安装

```bash
composer require steven-qiang/yande-client
```

### 用法

每个资源是独立的一类静态方法，不需要持有客户端实例：

```php
require 'vendor/autoload.php';

use StevenQiang\Yande\Api\Posts;
use StevenQiang\Yande\Api\Tags;

$list = Posts::index(1);                    // 首页第 1 页
$list = Posts::tag('cat', 1);               // 某个 tag 的图片
$list = Tags::search('miku', 'count', 0);   // 标签搜索
```

连接参数设置一次即可：

```php
use StevenQiang\Yande\Config;

Config::configure([
    'proxy' => 'http://127.0.0.1:7897',
    'timeout' => 20,
]);
```

`transport` 默认是 `auto`：PHP 流直接使用系统证书存储，不需要配 CA bundle。要强制走某一种时把 `transport` 设成 `curl` 或 `stream`，只有该传输方式需要指定证书文件时才传 `ca_bundle`。

### 作为 HTTP 接口运行

```bash
php -S 127.0.0.1:8000
```

```
http://127.0.0.1:8000/example.php?page=1
http://127.0.0.1:8000/example.php?do=tag&tag=cat&page=1
http://127.0.0.1:8000/example.php?do=searchTag&keyword=miku&order=count&type=0
```

参数非法返回 400，上游失败返回 502，其余返回 500。

## npm

### 安装

```bash
npm install yande-client
```

### 用法

每个资源是一个纯函数模块，只导入用到的部分：

```js
import { index, tag } from 'yande-client/posts';
import { search } from 'yande-client/tags';

const latest = await index(1);
const tagged = await tag('cat', 1);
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

configure({ timeout: 30000 });
```

参数非法抛 `TypeError`；请求或解析失败抛 `YandeError`，带可选 `statusCode`。

## 返回结构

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

- `message` 成功时为空字符串
- `thumb` 来自 `preview_url`，`large` 来自 `file_url`
- `alt` 由 `rating` / `score` / `tags` / `author` 组装

## 方法

### 图片

类 `StevenQiang\Yande\Api\Posts`，模块 `yande-client/posts`。

| 方法 | 参数 | 返回 |
| --- | --- | --- |
| `index(page = 1, limit = 40)` | 首页图片 | `Post[]` |
| `tag(tag, page = 1, limit = 40)` | 某个 tag 的图片 | `Post[]` |
| `get(id)` | 单张图片，不存在时 `null` | `Post \| null` |
| `list(options)` | `tags`、`page`、`limit`、`apiVersion`、`includeTags`、`includePools` | `Post[]` 或 v2 结构 |

`list()` 支持网站上的全部 meta tag，例如 `rating:s`、`order:score`、`id:1..100`、`holds:false`。

`apiVersion: 2` 返回 v2 结构 `{ posts, pool_posts, pools, tags }`，其中 `tags` 是 tag 名到类型的映射。

### 标签

类 `StevenQiang\Yande\Api\Tags`，模块 `yande-client/tags`。

| 方法 | 参数 | 返回 |
| --- | --- | --- |
| `list(options)` | `limit`、`page`、`order`、`id`、`afterId`、`name`、`namePattern` | `Tag[]` |
| `search(keyword, order = 'name', type = 0, limit = 40)` | `order`：`name` / `count` / `date`；`type`：`0` General、`1` Artist、`3` Copyright、`4` Character、`5` Circle、`6` Faults | `Tag[]` |
| `related(tags, type?)` | `tags` 字符串或数组；`type`：`general` / `artist` / `copyright` / `character` | `map` |

### 画师

类 `StevenQiang\Yande\Api\Artists`，模块 `yande-client/artists`。

| 方法 | 参数 | 返回 |
| --- | --- | --- |
| `list(options)` | `name`、`order`（`date` / `name`）、`page` | `Artist[]` |

### 评论

类 `StevenQiang\Yande\Api\Comments`，模块 `yande-client/comments`。

| 方法 | 参数 | 返回 |
| --- | --- | --- |
| `list(postId)` | 某张图片的评论 | `Comment[]` |

### 图集

类 `StevenQiang\Yande\Api\Pools`，模块 `yande-client/pools`。

| 方法 | 参数 | 返回 |
| --- | --- | --- |
| `list(options)` | `query`、`page` | `Pool[]` |
| `get(id, page = 1)` | 图集及其图片 | `PoolDetail` |

### Wiki

类 `StevenQiang\Yande\Api\Wiki`，模块 `yande-client/wiki`。

| 方法 | 参数 | 返回 |
| --- | --- | --- |
| `list(options)` | `order`（`title` / `date`）、`limit`、`page`、`query` | `WikiPage[]` |

### 注释

类 `StevenQiang\Yande\Api\Notes`，模块 `yande-client/notes`。

| 方法 | 参数 | 返回 |
| --- | --- | --- |
| `list(postId)` | 某张图片的注释 | `Note[]` |
| `search(query)` | 搜索注释正文 | `Note[]` |
| `history(options)` | `limit`、`page`、`postId`、`id` | `Note[]` |

### 用户、论坛、收藏

| 资源 | 类 / 模块 | 方法 |
| --- | --- | --- |
| 用户 | `Users` / `yande-client/users` | `list(options)`，支持 `id`、`name` |
| 论坛 | `Threads` / `yande-client/threads` | `list(parentId?)` |
| 收藏 | `Favorites` / `yande-client/favorites` | `list(postId)` |

### 未封装

写接口（`post/create`、`post/update`、`tag/update`、`wiki/update`、`pool/create` 等）没有实现：它们需要登录态，不在只读客户端的范围内。

## 开发

需要 PHP 7.4+ 与 Node 18+。

```bash
pnpm install                 # 安装 git 钩子、workspace 依赖与工具链
pnpm setup:php-cs-fixer      # 下载 PHP CS Fixer

pnpm lint                    # 对 js/ 跑 ESLint
pnpm lint:fix                # ESLint 自动修复
pnpm lint:php                # PHP CS Fixer 检查
pnpm lint:php:fix            # PHP CS Fixer 修复

php tests/run.php            # PHP 单元测试，不联网
php tests/integration.php    # PHP 集成测试，真实请求 yande.re
pnpm test                    # 构建 npm 包并跑其测试
```

提交前 husky 会检查两种语言：`pre-commit` 跑 lint-staged（对 `js/**/*.{ts,js}` 跑 ESLint，对 `**/*.php` 跑 PHP CS Fixer），`commit-msg` 按 `commitlint.config.js` 的 Conventional Commits 规则跑 commitlint。

## 目录结构

```
.
├── autoload.php            不依赖 composer 的自动加载
├── src/
│   ├── Config.php          地址、超时、代理与 CA 证书
│   ├── Request.php         GET 与 JSON 解析
│   ├── Support.php         常量与共享辅助
│   ├── HttpClient.php      基于 stream 的 HTTP 客户端
│   ├── YandeException.php  请求失败
│   └── Api/                每个资源一个类，静态方法
├── tests/
│   ├── fixtures/           录制的接口响应
│   ├── run.php             单元测试
│   └── integration.php     集成测试
├── example.php             HTTP 接口示例
├── composer.json
└── js/                     npm 包
    ├── src/
    │   ├── config.ts       配置与参数合并
    │   ├── request.ts      GET 与 JSON 解析
    │   ├── helpers.ts      映射与校验辅助
    │   ├── constants.ts    限制与枚举
    │   ├── errors.ts       YandeError
    │   ├── index.ts        对外导出
    │   ├── types/          每个资源一个类型文件
    │   └── <resource>.ts   每个资源一个模块，纯函数
    ├── test/
    └── package.json
```

## 限制

- 依赖 yande.re 的响应字段；`alt` 的组装方式需要随字段变化调整
- 只读，不支持下载图片
- 有频率限制，请求过密会返回非 2xx

## 发布

发布由 GitHub Actions 自动完成（`.github/workflows/release.yml`）：

- npm：推送到 `master` 后 semantic-release 按 Conventional Commits 发布 `js/` 包
- PHP：Packagist 读取本仓库，发布任务创建的 tag 即包版本

## 许可证

MIT，见 [LICENSE](LICENSE)。
