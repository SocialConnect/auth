<?php
/**
 * @author Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace Test\Common;

use SocialConnect\Common\ArrayHydrator;
use SocialConnect\Common\Entity\User;
use SocialConnect\Provider\Exception\InvalidResponse;

class ArrayHydratorTest extends AbstractProviderTestCase
{
    public function testHydrationSuccess()
    {
        $hydrator = new ArrayHydrator([
            'firstname' => 'firstname',
            'sex' => static function ($value, User $user) {
                $user->setGender($value);
            },
            'image.picture' => 'pictureURL',
        ]);

        /** @var User $user */
        $user = $hydrator->hydrate(new User(), [
            'firstname' => $expectedFirstName = 'Dima',
            'image' => [
                'picture' => $expectedPictureUrl = 'https://host.com/avatar.jpeg'
            ],
            'sex' => $expectedSex = 'female'
        ]);

        parent::assertEquals($expectedFirstName, $user->firstname);
        parent::assertEquals($expectedPictureUrl, $user->pictureURL);
        parent::assertEquals($expectedSex, $user->getGender());
    }

    public function testHydrationConvertsScalarsToPropertyTypes()
    {
        $hydrator = new ArrayHydrator([
            'id' => 'id',
            'verified' => 'emailVerified',
        ]);

        $user = $hydrator->hydrate(new User(), ['id' => 12345, 'verified' => 1]);

        parent::assertSame('12345', $user->id);
        parent::assertTrue($user->emailVerified);
    }

    public function testHydrationConvertsStringBooleans()
    {
        $hydrator = new ArrayHydrator(['email_verified' => 'emailVerified']);

        foreach (['false' => false, '0' => false, 'true' => true, '1' => true] as $value => $expected) {
            $user = $hydrator->hydrate(new User(), ['email_verified' => (string) $value]);

            parent::assertSame($expected, $user->emailVerified);
        }
    }

    public function testHydrationThrowsInvalidResponseOnUnexpectedType()
    {
        $hydrator = new ArrayHydrator(['name' => 'fullname']);

        $this->expectException(InvalidResponse::class);
        $this->expectExceptionMessage('API returned unexpected type array for "fullname" field');

        $hydrator->hydrate(new User(), ['name' => ['Alice']]);
    }
}
