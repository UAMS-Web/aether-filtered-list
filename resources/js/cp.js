// Control Panel entry point. Components and fieldtypes register inside the booting callback,
// so they run once Statamic has initialized.
import FilteredListColumnsFieldtype from './components/fieldtypes/FilteredListColumnsFieldtype.vue';

Statamic.booting(() => {
    // The block's column roles field; Statamic looks a fieldtype's component up as `<component>-fieldtype`
    Statamic.$components.register('filtered_list_columns-fieldtype', FilteredListColumnsFieldtype);
});
