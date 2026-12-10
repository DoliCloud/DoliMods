# DoleCommerce hook contexts

Other modules extend the storefront by declaring one of these contexts in their own
`module_parts['hooks']` and implementing the matching method in their `actions_<module>.class.php`.

Status: **draft** (phase 0). The list of hook methods per context is completed as each page is built.

| Context | Zone | Planned extension points |
|---|---|---|
| `dolecommercecart` | Cart and mini-cart | before/after the cart lines, in the totals block |
| `dolecommerceproduct` | Product page | before/after the price block, extra product tabs |
| `dolecommercecheckout` | One-page checkout | order summary, shipping step, payment step |
| `dolecommerceaccount` | Customer account | extra account sections and menu entries |
| `dolecommerceheader` | Site header | extra header blocks |
| `dolecommercefooter` | Site footer | extra footer blocks |

Pattern used by the module:

```php
$hookmanager->initHooks(array('dolecommercecart'));
$reshook = $hookmanager->executeHooks('printCartLines', $parameters, $object, $action);
```

Each extension point is documented here with an example when it is implemented.
