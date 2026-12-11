<?php

namespace Behat\Mink\Tests\Driver\Form;

use Behat\Mink\Exception\DriverException;
use Behat\Mink\Tests\Driver\TestCase;

final class SelectTest extends TestCase
{
    public function testMultiselect(): void
    {
        $this->getSession()->visit($this->pathTo('/multiselect_form.html'));
        $webAssert = $this->getAssertSession();
        $page = $this->getSession()->getPage();
        $this->assertEquals('Multiselect Test', $webAssert->elementExists('css', 'h1')->getText());

        $selectWithoutOption = $webAssert->fieldExists('select_without_option');
        $this->assertSame('', $selectWithoutOption->getValue());

        $selectWithNoOptionSelected = $webAssert->fieldExists('select_first_option_is_selected_by_default');
        $this->assertEquals('1', $selectWithNoOptionSelected->getValue());

        $select = $webAssert->fieldExists('select_number');
        $multiSelect = $webAssert->fieldExists('select_multiple_numbers[]');
        $secondMultiSelect = $webAssert->fieldExists('select_multiple_values[]');

        $this->assertEquals('20', $select->getValue());
        $this->assertSame([], $multiSelect->getValue());
        $this->assertSame(['2', '3'], $secondMultiSelect->getValue());

        $select->selectOption('thirty');
        $this->assertEquals('30', $select->getValue());

        $multiSelect->selectOption('one', true);

        $this->assertSame(['1'], $multiSelect->getValue());

        $multiSelect->selectOption('three', true);

        $this->assertEquals(['1', '3'], $multiSelect->getValue());

        $secondMultiSelect->selectOption('two');
        $this->assertSame(['2'], $secondMultiSelect->getValue());

        $button = $page->findButton('Register');
        $this->assertNotNull($button);
        $button->press();

        $out = <<<'OUT'
  agreement = `off`,
  select_first_option_is_selected_by_default = `1`,
  select_multiple_numbers = array(
    0 = `1`,
    1 = `3`,
  ),
  select_multiple_values = array(
    0 = `2`,
  ),
  select_number = `30`,
OUT;
        $this->assertStringContainsString($out, $page->getContent());
    }

    /**
     * @dataProvider elementSelectedStateCheckDataProvider
     */
    public function testElementSelectedStateCheck(string $selectName, string $optionValue, string $optionText): void
    {
        $session = $this->getSession();
        $webAssert = $this->getAssertSession();
        $session->visit($this->pathTo('/multiselect_form.html'));
        $select = $webAssert->fieldExists($selectName);

        $option = $webAssert->elementExists('named', ['option', $optionValue], $select);

        $this->assertFalse($option->isSelected());
        $select->selectOption($optionText);
        $this->assertTrue($option->isSelected());
    }

    /**
     * @return iterable<array{string, string, string}>
     */
    public static function elementSelectedStateCheckDataProvider(): iterable
    {
        return [
            ['select_number', '30', 'thirty'],
            ['select_multiple_numbers[]', '2', 'two'],
        ];
    }

    public function testSetValueSingleSelect(): void
    {
        $session = $this->getSession();
        $session->visit($this->pathTo('/multiselect_form.html'));
        $select = $this->getAssertSession()->fieldExists('select_number');

        $select->setValue('10');
        $this->assertEquals('10', $select->getValue());
    }

    public function testSetValueMultiSelect(): void
    {
        $session = $this->getSession();
        $session->visit($this->pathTo('/multiselect_form.html'));
        $select = $this->getAssertSession()->fieldExists('select_multiple_values[]');

        $select->setValue(['1', '2']);
        $this->assertEquals(['1', '2'], $select->getValue());
    }

    /**
     * @dataProvider provideBooleanValues
     */
    public function testSetBooleanValue(bool $value): void
    {
        $session = $this->getSession();
        $session->visit($this->pathTo('/multiselect_form.html'));
        $select = $this->getAssertSession()->fieldExists('select_number');

        $this->expectException(DriverException::class);
        $select->setValue($value);
    }

    /**
     * @return iterable<array{bool}>
     */
    public static function provideBooleanValues(): iterable
    {
        yield [true];
        yield [false];
    }

    /**
     * @see https://github.com/Behat/Mink/issues/193
     */
    public function testOptionWithoutValue(): void
    {
        $session = $this->getSession();
        $session->visit($this->pathTo('/issue193.html'));

        $session->getPage()->selectFieldOption('options-without-values', 'Two');
        $this->assertEquals('Two', $this->findById('options-without-values')->getValue());

        $this->assertTrue($this->findById('two')->isSelected());
        $this->assertFalse($this->findById('one')->isSelected());

        $session->getPage()->selectFieldOption('options-with-values', 'two');
        $this->assertEquals('two', $this->findById('options-with-values')->getValue());
    }

    /**
     * @see https://github.com/Behat/Mink/issues/131
     */
    public function testAccentuatedOption(): void
    {
        $this->getSession()->visit($this->pathTo('/issue131.html'));
        $page = $this->getSession()->getPage();

        $page->selectFieldOption('foobar', 'Gimme some accentués characters');

        $field = $page->findField('foobar');

        $this->assertNotNull($field);
        $this->assertEquals('1', $field->getValue());
    }

    public function testWithDisabledNotSelected(): void
    {
        $session = $this->getSession();
        $session->visit($this->pathTo('/multiselect_form.html'));
        $select = $this->getAssertSession()->fieldExists('select_with_disabled_not_selected');

        $select->setValue('2');
        $this->assertEquals('2', $select->getValue());

        $session->getPage()->pressButton('Register');

        $out = <<<'OUT'
  select_with_disabled_not_selected = `2`,
OUT;
        $this->assertStringContainsString($out, $session->getPage()->getContent());

    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideDisabledPreSelected(): iterable
    {
        yield 'option is disabled' => ['select_with_disabled_pre_selected'];
        yield 'option is in disabled optgroup' => ['select_with_disabled_optgroup_pre_selected'];
    }

    /**
     * @dataProvider provideDisabledPreselected
     */
    public function testWithDisabledPreSelectedDoesNotSubmitByDefault(string $fieldName): void
    {
        $session = $this->getSession();
        $session->visit($this->pathTo('/multiselect_form.html'));
        $this->getAssertSession()->fieldExists($fieldName);

        $session->getPage()->pressButton('Register');
        $this->assertStringNotContainsString($fieldName, $session->getPage()->getContent());
    }

    /**
     * @dataProvider provideDisabledPreselected
     *
     * @see https://github.com/minkphp/MinkBrowserKitDriver/issues/189
     */
    public function testWithDisabledPreSelectedSubmitsWhenValueChanged(string $fieldName): void
    {
        $session = $this->getSession();
        $session->visit($this->pathTo('/multiselect_form.html'));
        $select = $this->getAssertSession()->fieldExists($fieldName);

        $select->setValue('2');
        $this->assertEquals('2', $select->getValue());
        $session->getPage()->pressButton('Register');

        $this->assertStringContainsString(sprintf('  %s = `2`', $fieldName), $session->getPage()->getContent());
    }

    public function testMultiWithDisabledPreSelectedDoesNotSubmitByDefault(): void
    {
        $session = $this->getSession();
        $session->visit($this->pathTo('/multiselect_form.html'));
        $this->getAssertSession()->fieldExists('select_multi_with_disabled_pre_selected[]');

        $session->getPage()->pressButton('Register');
        $this->assertStringNotContainsString(
            'select_multi_with_disabled_pre_selected',
            $session->getPage()->getContent()
        );
    }

    public function testMultiWithDisabledPreSelectedSubmitsWhenChanged(): void
    {
        $session = $this->getSession();
        $session->visit($this->pathTo('/multiselect_form.html'));
        $select = $this->getAssertSession()->fieldExists('select_multi_with_disabled_pre_selected[]');

        $select->selectOption('1', true);
        $select->selectOption('3', true);

        $this->assertSame(
        // This looks unusual, but it is correct browser behaviour: selecting more options in a multi-select does
        // not clear the `selected` status on a previously selected option, even if it is disabled.
        // The `disabled` filtering happens at the point of selecting submittable elements for submission.
            ['initial', '1', '3'],
            $select->getValue(),
            'Should have correct client-side selection'
        );

        $session->getPage()->pressButton('Register');

        $out = <<<'OUT'
  select_multi_with_disabled_pre_selected = array(
    0 = `1`,
    1 = `3`,
  ),
OUT;
        $this->assertStringContainsString(
            $out,
            $session->getPage()->getContent(),
            'Does not include disabled selected values on submission'
        );
    }

}
