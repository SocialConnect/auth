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

    public function testDeprecatedConstantsMatchGender(): void
    {
        $user = new User();

        $user->setGender(User::SEX_MALE);
        parent::assertSame(User::GENDER_MALE, $user->getGender());
        parent::assertSame('male', User::SEX_MALE);

        $user->setGender(User::SEX_FEMALE);
        parent::assertSame(User::GENDER_FEMALE, $user->getGender());
        parent::assertSame('female', User::SEX_FEMALE);
    }

    public function testSetGenderInvalid(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new User())->setGender('unknown');
    }
}
