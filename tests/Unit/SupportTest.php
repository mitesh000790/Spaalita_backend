<?php

namespace Tests\Unit;

use App\Exceptions\CastException;
use App\Support\ExtendedJson;
use App\Support\Like;
use App\Support\ListInput;
use App\Support\ObjectId;
use App\Support\TypeCaster;
use App\Support\WordPressPassword;
use PHPUnit\Framework\TestCase;

class SupportTest extends TestCase
{
    public function test_type_caster(): void
    {
        $this->assertSame('a@b.c', TypeCaster::string(' A@B.C ', 'email', ['trim' => true, 'lowercase' => true]));
        $this->assertNull(TypeCaster::number('', 'qty'));
        $this->assertSame(12, TypeCaster::number('12', 'qty'));
        $this->assertTrue(TypeCaster::boolean('yes', 'flag'));
        $this->assertFalse(TypeCaster::boolean('0', 'flag'));
        $this->assertSame(['x'], TypeCaster::stringArray('x', 'list'));

        $this->expectException(CastException::class);
        TypeCaster::objectId('123', 'id');
    }

    public function test_list_input_like_and_object_ids(): void
    {
        $this->assertSame(['a', 'b'], ListInput::parse('["a","b"]'));
        $this->assertSame(['a'], ListInput::parse('a'));
        $this->assertSame([], ListInput::parseOptional(''));
        $this->assertSame('%50\\%\\_off%', Like::contains('50%_off'));
        $this->assertTrue(ObjectId::isValid(ObjectId::generate()));
        $this->assertFalse(ObjectId::isValid('xyz'));
    }

    public function test_extended_json_values(): void
    {
        $decoded = ExtendedJson::decode(['_id' => ['$oid' => 'abc'], 'n' => ['$numberLong' => '5'], 'at' => ['$date' => ['$numberLong' => '0']]]);

        $this->assertSame('abc', $decoded['_id']);
        $this->assertSame(5, $decoded['n']);
        $this->assertSame('1970-01-01', $decoded['at']->toDateString());
    }

    public function test_wordpress_password_formats(): void
    {
        $wp = '$wp'.password_hash(base64_encode(hash_hmac('sha384', 'secret', 'wp-sha384', true)), PASSWORD_BCRYPT, ['cost' => 4]);

        $this->assertTrue(WordPressPassword::isWordPressHash($wp));
        $this->assertTrue(WordPressPassword::check('secret', $wp));
        $this->assertFalse(WordPressPassword::check('wrong', $wp));
        $this->assertFalse(WordPressPassword::check('secret', '$P$broken'));
        $this->assertFalse(WordPressPassword::isWordPressHash(null));
    }
}
