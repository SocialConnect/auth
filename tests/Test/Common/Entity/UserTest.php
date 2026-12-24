<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */

namespace Test\Common\Entity;

use SocialConnect\Common\Entity\User;

class UserTest extends \PHPUnit\Framework\TestCase
{
    public function testGenderIsNullByDefault(): void
    {
        parent::assertNull((new User())->getGender());
    }

    public function testSetGender(): void
    {
        $user = new User();

        foreach (User::VALID_GENDERS as $gender) {
            $user->setGender($gender);
            parent::assertSame($gender, $user->getGender());
        }

        $user->setGender(null);
        parent::assertNull($user->getGender());
    }

    public function testSetGenderInvalid(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new User())->setGender('unknown');
    }
}
