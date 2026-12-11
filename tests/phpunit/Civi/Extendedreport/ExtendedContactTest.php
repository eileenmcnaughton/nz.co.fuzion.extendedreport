<?php

namespace Civi\Extendedreport;

use Civi\Api4\CustomField;
use Civi\Api4\CustomGroup;

/**
 * Test contribution DetailExtended class.
 *
 * Tips:
 *  - With HookInterface, you may implement CiviCRM hooks directly in the test class.
 *    Simply create corresponding functions (e.g. "hook_civicrm_post(...)" or similar).
 *  - With TransactionalInterface, any data changes made by setUp() or test****() functions will
 *    rollback automatically -- as long as you don't manipulate schema or truncate tables.
 *    If this test needs to manipulate schema or truncate tables, then either:
 *       a. Do all that using setupHeadless() and Civi\Test.
 *       b. Disable TransactionalInterface, and handle all setup/teardown yourself.
 *
 * @group headless
 */
class ExtendedContactTest extends BaseTestClass {

  protected $contacts = [];

  public function setUp(): void {
    parent::setUp();
    $this->enableAllComponents();
    $this->createCustomGroupWithField(['CustomField' => ['html_type' => 'CheckBox', 'option_values' => ['two' => 'A couple', 'three' => 'A few', 'four' => 'Too Many']]]);
    $contact = $this->callApiV3Success('Contact', 'create', ['organization_name' => 'Amazons', 'last_name' => 'Woman', 'contact_type' => 'Organization', 'custom_' . $this->customFieldID => 'three']);

    $this->contacts[] = $contact['id'];
    $contact = $this->callApiV3Success('Contact', 'create', [
      'first_name' => 'Wonder',
      'last_name' => 'Woman',
      'contact_type' => 'Individual',
      'employer_id' => $contact['id'],
      'custom_' . $this->customFieldID => 'two',
      'gender_id' => 'Female',
    ]);
    $this->contacts[] = $contact['id'];
  }

  /**
   * Clean up after test.
   */
  public function tearDown(): void {
    CustomField::delete(FALSE)->addWhere('id', '=', $this->customFieldID)->execute();
    CustomGroup::delete(FALSE)->addWhere('id', '=', $this->customGroupID)->execute();
    parent::tearDown();
  }

  /**
   * Test rows retrieval.
   */
  public function testGetRows(): void {
    $params = [
      'report_id' => 'contact/contactextended',
      'aggregate_column_headers' => 'civicrm_contact_gender_id',
      'aggregate_row_headers' => 'custom_' . $this->customFieldID,
    ];
    $this->callApiV3Success('ReportTemplate', 'getrows', $params);

    $params = [
      'report_id' => 'contact/contactextended',
      'aggregate_column_headers' => 'custom_' . $this->customFieldID,
      'aggregate_row_headers' => 'civicrm_contact_gender_id',
    ];
    $rows = $this->callApiV3Success('ReportTemplate', 'getrows', $params)['values'];
    $this->assertEquals('Female', $rows[1]['civicrm_contact_civicrm_contact_gender_id']);
  }

}
