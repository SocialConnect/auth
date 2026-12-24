<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry @ovr <talk@dmtry.me>
 */

namespace SocialConnect\Common\Entity;

class User extends \stdClass
{
    /**
     * @deprecated Use GENDER_MALE instead!
     */
    const SEX_MALE = 'male_deprecated';
    
    /**
     * @deprecated Use GENDER_FEMALE instead!
     */
    const SEX_FEMALE = 'female_deprecated';
    
    const GENDER_MALE = 'male';
    const GENDER_FEMALE = 'female';
    const GENDER_OTHER = 'other';

    /**
     * Values accepted by setGender()
     */
    const VALID_GENDERS = [
        self::GENDER_MALE,
        self::GENDER_FEMALE,
        self::GENDER_OTHER,
    ];

    /**
     * @var string
     */
    public $id;

    /**
     * @var string
     */
    public $firstname;

    /**
     * @var string
     */
    public $lastname;

    /**
     * @var string
     */
    public $email;

    /**
     * @var bool
     */
    public $emailVerified = false;

    /**
     * @var \DateTime|null
     */
    protected $birthday;

    /**
     * @var string|null
     */
    public $username;

    /**
     * One of the GENDER_-constants or null when the provider did not supply it
     *
     * @var string|null
     */
    protected $gender;

    /**
     * @var string|null
     */
    public $fullname;

    /**
     * @var string|null
     */
    public $pictureURL;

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
        if ($gender === self::SEX_MALE) {
            trigger_error('the constant SEX_MALE is deprecated. use GENDER_MALE instead', E_USER_DEPRECATED);
            $gender = self::GENDER_MALE;
        }
        
        if ($gender === self::SEX_FEMALE) {
            trigger_error('the constant SEX_FEMALE is deprecated. use GENDER_FEMALE instead', E_USER_DEPRECATED);
            $gender = self::GENDER_FEMALE;
        }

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
