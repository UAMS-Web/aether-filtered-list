A site that should not offer the Filtered List block can hide it from the page builder's picker without removing the add-on.

## Steps

1. Publish the page builder's configuration, if the site has not already, so `config/aether-page-builder.php` exists.
2. Add the block's handle to its disabled list:

   ```php
   // config/aether-page-builder.php
   'blocks' => [
       'disabled' => ['uamsweb_block_filtered_list'],
   ],
   ```

3. Reload the Control Panel. The picker no longer lists **Filtered List**; the page builder's other blocks stay.

## Reference

- [Reference](Reference.md): the block's handle and fields.
