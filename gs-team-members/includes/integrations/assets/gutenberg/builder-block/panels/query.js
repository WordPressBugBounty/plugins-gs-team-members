/**
 * Query tab.
 *
 * Ported from the "query_settings" tab of dev/shortcode/pages/shortcode.vue.
 */

import { NumberField, SelectField, TermsField, ToggleField } from '../controls';
import { isOn, isProActive, label as uiLabel, taxonomySettings, translate } from '../data';

const React = window.React;

const { PanelBody } = wp.components;

// Include and Exclude keys per taxonomy, matching Shortcode::taxonomy_query_keys() in PHP.
const TAXONOMIES = [
	{ settingKey: 'group', excludeKey: 'exclude_group', optionsKey: 'group', enableKey: 'enable_group_tax', labelKey: 'group_tax_plural_label' },
	{ settingKey: 'tag', excludeKey: 'exclude_tag', optionsKey: 'tag', enableKey: 'enable_tag_tax', labelKey: 'tag_tax_plural_label' },
	{ settingKey: 'location', excludeKey: 'exclude_location', optionsKey: 'location', enableKey: 'enable_location_tax', labelKey: 'location_tax_plural_label', pro: true },
	{ settingKey: 'language', excludeKey: 'exclude_language', optionsKey: 'language', enableKey: 'enable_language_tax', labelKey: 'language_tax_plural_label', pro: true },
	{ settingKey: 'specialty', excludeKey: 'exclude_specialty', optionsKey: 'specialty', enableKey: 'enable_specialty_tax', labelKey: 'specialty_tax_plural_label', pro: true },
	{ settingKey: 'gender', excludeKey: 'exclude_gender', optionsKey: 'gender', enableKey: 'enable_gender_tax', labelKey: 'gender_tax_plural_label', pro: true },
	{ settingKey: 'include_extra_one', excludeKey: 'exclude_extra_one', optionsKey: 'extra_one', enableKey: 'enable_extra_one_tax', labelKey: 'extra_one_tax_plural_label', pro: true },
	{ settingKey: 'include_extra_two', excludeKey: 'exclude_extra_two', optionsKey: 'extra_two', enableKey: 'enable_extra_two_tax', labelKey: 'extra_two_tax_plural_label', pro: true },
	{ settingKey: 'include_extra_three', excludeKey: 'exclude_extra_three', optionsKey: 'extra_three', enableKey: 'enable_extra_three_tax', labelKey: 'extra_three_tax_plural_label', pro: true },
	{ settingKey: 'include_extra_four', excludeKey: 'exclude_extra_four', optionsKey: 'extra_four', enableKey: 'enable_extra_four_tax', labelKey: 'extra_four_tax_plural_label', pro: true },
	{ settingKey: 'include_extra_five', excludeKey: 'exclude_extra_five', optionsKey: 'extra_five', enableKey: 'enable_extra_five_tax', labelKey: 'extra_five_tax_plural_label', pro: true }
];

// Note under each field, e.g. "Hide members in these groups."
function queryNote( key, taxonomy ) {
	return ( translate( key ) || '%s' ).replace( '%s', String( taxonomy.label ).toLowerCase() );
}

function enabledTaxonomies() {

	const settings = taxonomySettings();

	return TAXONOMIES.filter( ( taxonomy ) => {

		// Pro taxonomies are not registered without Pro, so they have no terms to pick.
		if ( taxonomy.pro && ! isProActive() ) {
			return false;
		}

		if ( typeof settings[ taxonomy.enableKey ] === 'undefined' ) {
			return true;
		}

		return 'on' === settings[ taxonomy.enableKey ];

	} ).map( ( taxonomy ) => {
		return Object.assign( {}, taxonomy, {
			label: settings[ taxonomy.labelKey ] || taxonomy.optionsKey
		} );
	} );
}

export default function QueryPanels( { attributes, setAttributes } ) {

	const field = { attributes, setAttributes };
	const taxonomies = enabledTaxonomies();
	const showNum = ! isOn( attributes.gs_member_pagination );

	return (
		<React.Fragment>

			<PanelBody title={ translate( 'query-settings' ) } initialOpen={ true }>

				{ showNum && (
					<NumberField
						{ ...field }
						settingKey="num"
						label={ translate( 'num', 'Number of Members' ) }
						help={ translate( 'num--details', 'Use -1 to show all members' ) }
					/>
				) }

				<SelectField
					{ ...field }
					settingKey="orderby"
					label={ translate( 'orderby', 'Order By' ) }
				/>

				<SelectField
					{ ...field }
					settingKey="order"
					label={ translate( 'order' ) }
				/>

				<SelectField
					{ ...field }
					settingKey="taxonomy_orderby"
					label={ translate( 'taxonomy_orderby', 'Taxonomy Order By' ) }
				/>

				<SelectField
					{ ...field }
					settingKey="taxonomy_order"
					optionsKey="order"
					label={ translate( 'taxonomy_order', 'Taxonomy Order' ) }
				/>

				<ToggleField
					{ ...field }
					settingKey="taxonomy_hide_empty"
					label={ translate( 'taxonomy_hide_empty', 'Hide Empty Taxonomies' ) }
				/>

			</PanelBody>

			{ taxonomies.length > 0 && (
				<React.Fragment>

					<PanelBody title={ uiLabel( 'include_terms' ) } initialOpen={ false }>
						{ taxonomies.map( ( taxonomy ) => (
							<TermsField
								key={ 'include_' + taxonomy.settingKey }
								{ ...field }
								settingKey={ taxonomy.settingKey }
								optionsKey={ taxonomy.optionsKey }
								label={ taxonomy.label }
								help={ queryNote( 'query-include--note', taxonomy ) }
							/>
						) ) }
					</PanelBody>

					<PanelBody title={ uiLabel( 'exclude_terms' ) } initialOpen={ false }>
						{ taxonomies.map( ( taxonomy ) => (
							<TermsField
								key={ taxonomy.excludeKey }
								{ ...field }
								settingKey={ taxonomy.excludeKey }
								optionsKey={ taxonomy.optionsKey }
								label={ taxonomy.label }
								help={ queryNote( 'query-exclude--note', taxonomy ) }
							/>
						) ) }
					</PanelBody>

				</React.Fragment>
			) }

		</React.Fragment>
	);
}
