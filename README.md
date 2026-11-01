# Live component form + stateless CSRF reproducer

Reproducer for [symfony/ux#3865](https://github.com/symfony/ux/issues/3865): Symfony 8.1, symfony/ux-live-component 3.6,
stateless CSRF from the recipe (`token_id: submit`, `stateless_token_ids: [submit, authenticate, logout]`).

```bash
composer install && php bin/phpunit --testdox
```

`tests/LiveCsrfTest.php` (all tests pass; the two "fails csrf" ones assert the bug):

1. A form POSTed with a double-submit token (as `csrf_protection_controller.js` does, also on a login form) makes
   `SameOriginCsrfTokenManager` require the double-submit on every later unsafe request of the session.
2. Live component requests (POST by default) never double-submit, so the form `ComponentWithFormTrait` submits on a
   re-render or a `LiveAction` gets "The CSRF token is invalid".
3. A GET re-render (`method: 'get'`), or a live request with no earlier double-submit POST, passes.
