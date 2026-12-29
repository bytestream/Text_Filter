<?php
/**
 * Tests for texts that hit a limit of PCRE.
 *
 * @author     David Dreschner
 * @category   Horde
 * @license    http://www.horde.org/licenses/lgpl21 LGPL 2.1
 * @package    Text_Filter
 * @subpackage UnitTests
 */

class Horde_Text_Filter_RegexLimitTest extends \PHPUnit\Framework\TestCase
{
    /** @var array */
    private $settings;

    public function setUp(): void
    {
        parent::setUp();
        $this->settings = array(
            'pcre.backtrack_limit' => ini_set('pcre.backtrack_limit', '10'),
            'pcre.jit' => ini_set('pcre.jit', '0')
        );
    }

    public function tearDown(): void
    {
        foreach ($this->settings as $name => $value) {
            ini_set($name, $value);
        }
        parent::tearDown();
    }

    /**
     * @dataProvider filterProvider
     */
    public function testTextIsKept($filter)
    {
        $text = str_repeat("some *text*\n", 20) . "-- \nsignature";

        $errors = array();
        set_error_handler(function ($errno, $errstr) use (&$errors) {
            $errors[] = $errstr;
            return true;
        });
        try {
            $filtered = Horde_Text_Filter::filter($text, $filter);
        } finally {
            restore_error_handler();
        }

        $this->assertSame(array(), $errors);
        $this->assertSame($text, $filtered);
    }

    /**
     * Without JIT, PCRE has no limit for the stack and the filter works. The
     * separate process ensures that no pattern was compiled without JIT before.
     *
     * @runInSeparateProcess
     */
    public function testLongTextIsKeptWithJit()
    {
        ini_set('pcre.backtrack_limit', '1000000');
        ini_set('pcre.jit', '1');
        $text = str_repeat('a', 50000);

        $this->assertStringContainsString(
            $text,
            Horde_Text_Filter::filter('*' . $text . '*', 'simplemarkup')
        );
    }

    public function testOtherTypesAreConvertedToText()
    {
        $this->assertSame('123', Horde_Text_Filter::filter(123, 'dimsignature'));
        $this->assertSame('', Horde_Text_Filter::filter(null, 'dimsignature'));
    }

    public function filterProvider()
    {
        return array(
            array('dimsignature'),
            array('simplemarkup')
        );
    }
}
