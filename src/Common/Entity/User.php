<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry @ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace SocialConnect\Common\Entity;

class User extends \stdClass
{
    public const string GENDER_MALE = 'male';
    public const string GENDER_FEMALE = 'female';
    public const string GENDER_OTHER = 'other';

    /**
     * Values accepted by setGender()
     */
    public const array VALID_GENDERS = [
        self::GENDER_MALE,
        self::GENDER_FEMALE,
        self::GENDER_OTHER,
    ];

    public ?string $id = null;

    public ?string $firstname = null;

    public ?string $lastname = null;

    public ?string $email = null;

    public bool $emailVerified = false;

    protected ?\DateTime $birthday = null;

    public ?string $username = null;

    /**
     * One of the GENDER_-constants or null when the provider did not supply it
     *
     * @var string|null
     */
    protected ?string $gender = null;

    public ?string $fullname = null;

    public ?string $pictureURL = null;

    /**
     * @return \DateTime|null
     */
    public function getBirthday(): ?\DateTime
    {
        return $this->birthday;
    }

    /**
     * @param \DateTime|null $birthday
     */
    public function setBirthday(?\DateTime $birthday): void
    {
        $this->birthday = $birthday;
    }

    /**
     * @return string|null One of the GENDER_-constants or null when it is not known
     */
    public function getGender(): ?string
    {
        return $this->gender;
    }

    /**
     * @param string|null $gender One of the GENDER_-constants or null when it is not known
     */
    public function setGender(?string $gender): void
    {
        if ($gender !== null && !in_array($gender, self::VALID_GENDERS, true)) {
            throw new \InvalidArgumentException('Argument $gender is not valid');
        }

        $this->gender = $gender;
    }
    
    /**
     * @deprecated use `getGender` instead
     */
    public function getSex() : ?string
    {
        trigger_error('getSex is deprecated. Use getGender instead', E_USER_DEPRECATED);
        return $this->getGender();
    }
    
    /**
     * @deprecated Use setGender instead
     */
    public function setSex(string $sex) : void
    {
        trigger_error('setSex is deprecated. Use setGender instead', E_USER_DEPRECATED);
        $this->setGender($sex);
    }
}
