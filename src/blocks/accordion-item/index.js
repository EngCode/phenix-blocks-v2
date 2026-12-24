/*
 * Accordion Item: a Group with the accordion-item class holding its Trigger and its Content; Open on Load is kept on both.
 * ===> 01 - Modules
 * ===> 02 - The Part
 * ===> 03 - Register Block
*/

//===> Modules <===//
import {__} from '@wordpress/i18n';
import metadata from './block.json';
import GroupEdit from '../group/edit';
import {groupSave} from '../group/save';
import {CopyStyleButton, GROUP_STYLE} from '../tabs/parts';
import {ItemTools} from '../accordion/parts';
import {itemContent} from '../group/components';
import {registerBlockType} from '@wordpress/blocks';

//===> The Part: always a trigger and a content (no other block can be added) <===//
const part = {
    own: ['open'],
    classes: () => 'accordion-item',
    inner: {
        allowedBlocks: ['phenix/accordion-trigger', 'phenix/accordion-content'], templateLock: 'insert',
        template: [['phenix/accordion-trigger', {content: __("Question", "pds-blocks")}], ['phenix/accordion-content', {}, itemContent()]],
    },
    label: __("Item Options", "pds-blocks"),
    title: __("Item", "pds-blocks"),
};

//===> Register Block <===//
registerBlockType(metadata, {
    icon : <svg viewBox="0 0 24 24" fill="none" stroke="#000" strokeWidth="1.5"><rect x="3" y="5" width="18" height="14" rx="1"/><path d="M3 10h18M6 7.5h8M17 7.5h1"/></svg>,
    edit : (props) => <GroupEdit {...props} part={{...part, helper: <ItemTools {...props} />, toolbar: <CopyStyleButton clientId={props.clientId} keys={GROUP_STYLE} within="phenix/accordion" />}} />,
    save : groupSave(part),
});
