# yande-client

[English](README.md) | [简体中文](README.zh-CN.md)

获取 [yande.re](https://yande.re) 的图片信息：首页列表、按 tag 取图、搜索 tag。

数据来自官方 JSON 接口（`/post.json`、`/tag.json`），零第三方依赖。

两种实现，返回结构完全一致：

| 包 | 位置 | 安装 |
| --- | --- | --- |
| PHP 7.4 - 8.4 | 仓库根目录 | `composer require steven-qiang/yande-client` |
| Node 18+ | `js/` 目录 | `npm install yande-client` |

## PHP 包

### 环境要求

- PHP >= 7.4
- 扩展：`json`、`openssl`
- 能访问 yande.re 的网络

TLS 校验始终开启，不提供关闭开关。

### 安装

```bash
composer require steven-qiang/yande-client
```

### 使用

```php
require 'vendor/autoload.php';

$yande = new StevenQiang\Yande\Yande();

$list = $yande->index(1);                        // 首页第 1 页
$list = $yande->tag('cat', 1);                   // tag 下第 1 页
$list = $yande->searchTag('miku', 'count', 0);   // 搜索 tag
```

代理与超时：

```php
$yande = new StevenQiang\Yande\Yande([
    'proxy' => 'http://127.0.0.1:7897',
    'timeout' => 20,
]);
```

### 作为 HTTP 接口

```bash
php -S 127.0.0.1:8000
```

```
http://127.0.0.1:8000/example.php?page=1
http://127.0.0.1:8000/example.php?do=tag&tag=cat&page=1
http://127.0.0.1:8000/example.php?do=searchTag&keyword=miku&order=count&type=0
```

参数非法返回 400，上游请求失败返回 502，其余异常返回 500。

## npm 包

### 安装

```bash
npm install yande-client
```

### 使用

```js
import { YandeClient } from 'yande-client';

const client = new YandeClient();

const latest = await client.index(1);
const tagged = await client.tag('cat', 1);
const found = await client.searchTag('miku', 'count', 0);
```

参数非法抛 `TypeError`，请求或解析失败抛 `YandeError`，带可选 `statusCode`。

详细说明见 [js/README.zh-CN.md](js/README.zh-CN.md)。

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

- `message` 正常时为空字符串，无数据时为 `"no data"`
- `thumb` 取接口的 `preview_url`，`large` 取 `file_url`
- `alt` 由 `rating` / `score` / `tags` / `author` 拼接

## 方法

| 方法 | 参数 | 返回 |
| --- | --- | --- |
| `index(page = 1, limit = 40)` | `page` 小于 1 按 1；`limit` 上限 100 | 图片列表 |
| `tag(tag, page = 1, limit = 40)` | `tag` 不能为空 | 图片列表 |
| `searchTag(keyword, order = 'name', type = 0, limit = 40)` | `order`: `name` / `count` / `date`；`type`: `0` General, `1` Artist, `3` Copyright, `4` Character, `5` Circle, `6` Faults | tag 列表 |

## 测试

```bash
# PHP 单元测试
php tests/run.php

# PHP 集成测试（真实请求 yande.re）
php tests/integration.php
YANDE_PROXY=http://127.0.0.1:7897 php tests/integration.php

# npm 包
cd js && npm test
```

## 目录结构

```
.
├── src/                    PHP 源码
├── tests/                  PHP 测试与共享 fixtures
├── example.php             HTTP 接口示例
├── composer.json
└── js/                     npm 包
    ├── src/                TypeScript 源码
    ├── test/
    └── package.json
```

## 已知限制

- 依赖 yande.re 的接口字段，接口变动时 `alt` 的拼接需要同步调整
- 只读，不提供下载图片的能力
- 有速率限制，高频请求会返回非 2xx

## 发布

发布由 GitHub Actions 自动完成（`.github/workflows/release.yml`）：

- npm：每次推送到 `master`，semantic-release 按 Conventional Commits 规则发布 `js/` 包
- PHP：Packagist 读取本仓库，发布任务创建的 tag 即为包版本

## 许可证

MIT，见 [LICENSE](LICENSE)。
