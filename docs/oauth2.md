---
layout: page
title: OAuth2
parent: Architecture
sidebar_label: OAuth2
nav_order: 6
---

`socialconnect/oauth2` package implements OAuth2 protocol and provide interfaces and abstract classes that 
allow developers to easily create OAuth2 clients.

- OAuth2 [RFC 6749](https://tools.ietf.org/html/rfc6749)

## Installation

You can install this package via composer:

```sh
$ composer require socialconnect/oauth2:^4.0
```

## Supported providers

Library has built in support for the following providers:

| Adapter Unique Name             | API Version  |
|---------------------------------|--------------|
| Amazon                          |              |
| Facebook                        | 3.3          |
| Vk (ВКонтакте)                  | 5.100        |
| Instagram                       |              |
| Google                          |              |
| GitHub                          |              |
| GitLab                          |              |
| Slack                           |              |
| BitBucket                       |              |
| Twitch                          |              |
| Vimeo                           |              |
| DigitalOcean                    |              |
| Yandex                          |              |
| MailRu                          |              |
| Microsoft (MSN)                 |              |
| Meetup                          |              |
| Odnoklassniki                   |              |
| Discord                         |              |
| LinkedIn                        |              |
| Yahoo!                          |              |
| Wordpress                       |              |
| [Twitter](/providers.html#twitter) | 2            |
| [AnyOAuth](/providers.html#anyoauth) |              |
