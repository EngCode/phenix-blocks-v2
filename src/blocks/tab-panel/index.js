/*
 * Tab Panel: a Group with the tab-panel class and the #id its button links to; the panels not shown first start hidden.
 * ===> 01 - Modules
 * ===> 02 - The Part
 * ===> 03 - Register Block
*/

//===> Modules <===//
import {__} from '@wordpress/i18n';
import metadata from './block.json';
import GroupEdit from '../group/edit';
import {groupSave} from '../group/save';
import {panelContent} from '../group/components';
import {CopyStyleButton, GROUP_STYLE} from '../tabs/parts';
import {registerBlockType} from '@wordpress/blocks';

//===> The Part <===//
const part = {
    own: ['isActive'],
    classes: (attributes) => `tab-panel${attributes.isActive ? '' : ' hidden'}`,
    inner: {templateLock: false, template: panelContent()},
    label: __("Panel Options", "pds-blocks"),
    title: __("Panel", "pds-blocks"),
};

//===> Register Block <===//
registerBlockType(metadata, {
    icon : <svg viewBox="0 0 24 24" fill="none" stroke="#000" strokeWidth="1.5"><path d="M3 9h18v11H3zM3 9V5h6v4"/></svg>,
    edit : (props) => <GroupEdit {...props} part={{...part, toolbar: <CopyStyleButton clientId={props.clientId} keys={GROUP_STYLE} />}} />,
    save : groupSave(part),
});
