---
layout: page
title: HTTP Client
parent: Architecture
sidebar_label: HTTP-Client
nav_order: 9
---

`socialconnect/http-client` is a package that provide PHP HTTP client with PSR-18 compatibility, that makes it easy 
to send HTTP requests and trivial to integrate with web services.

> It requires `guzzlehttp/psr7` 1.x, which Composer refuses to install because of security advisories. Use
> [Guzzle](/installation.html#using-guzzle-recommended) or any other client with PSR-18 compatibility instead.

```sh
composer require socialconnect/http-client:^1.0
```
