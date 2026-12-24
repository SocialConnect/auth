---
layout: page
title: OAuth1
parent: Architecture
sidebar_label: OAuth1
nav_order: 5
---

`socialconnect/oauth1` package implements OAuth1 protocol and provide interfaces and abstract classes that 
allow developers to easily create OAuth1 clients.

- OAuth1 [RFC 5849](https://tools.ietf.org/html/rfc5849)

## Installation

This package is a part of `socialconnect/auth`, you can install it via composer:

```sh
$ composer require socialconnect/auth:^4.0
```

## Supported providers

Library has built in support for the following providers:

| Adapter Unique Name             | API Version  |
|---------------------------------|--------------|
| Atlassian                       |              |
| Trello                          |              |
| Tumblr                          |              |
