<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
return [
    'NAVBAR_TITLE' => 'Social Login',
    'HEADING_TITLE' => 'Finish signing in',
    'HEADING_TITLE_ADDRESS' => 'Add your address',
    'TEXT_COMPLETE_PROFILE' => 'Your social account did not share everything we need. Please confirm your name and email to finish.',
    'TEXT_COMPLETE_ADDRESS' => 'Almost done — please add your address and phone number so we can ship your orders and reach you about them. This will be your default billing and shipping address.',
    'TEXT_SOCIAL_COMPANY' => 'Company (optional)',
    'TEXT_SOCIAL_STREET' => 'Street address',
    'TEXT_SOCIAL_SUBURB' => 'Address line 2 (optional)',
    'TEXT_SOCIAL_CITY' => 'City',
    'TEXT_SOCIAL_STATE' => 'State / Province',
    'TEXT_SOCIAL_SELECT_STATE' => 'Please select',
    'TEXT_SOCIAL_POSTCODE' => 'ZIP / Post code',
    'TEXT_SOCIAL_COUNTRY' => 'Country',
    'TEXT_SOCIAL_TELEPHONE' => 'Phone number',
    'TEXT_SOCIAL_SAVE_ADDRESS' => 'Save address and continue',
    'TEXT_SOCIAL_ADDRESS_ERROR' => 'Please check the highlighted fields and try again.',
    'TEXT_SOCIAL_ADDRESS_SAVED' => 'Your address has been saved.',
    'TEXT_SOCIAL_ERROR' => 'Social sign-in could not be completed. Please try again or sign in with your email and password.',
];
