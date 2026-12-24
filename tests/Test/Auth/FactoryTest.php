<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */

namespace Test\Auth;

use SocialConnect\Auth\CollectionFactory;
use Test\AbstractTestCase;
use Test\Provider\ProviderMock;

class FactoryTest extends AbstractTestCase
{
    public function testSuccessFactory()
    {
        $service = $this->getService();

        $vkProvider = (new CollectionFactory())->factory('Vk', array(
            'applicationId' => 'applicationIdTest',
            'applicationSecret' => 'applicationSecretTest'
        ), $service);

        $this->assertInstanceOf(\SocialConnect\OAuth2\Provider\Vk::class, $vkProvider);
        $consumer = $vkProvider->getConsumer();

        $this->assertSame('applicationIdTest', $consumer->getKey());
        $this->assertSame('applicationSecretTest', $consumer->getSecret());
    }

    public function testRegisterCustomProvider()
    {
        $factory = new CollectionFactory();
        $this->assertFalse($factory->has('MyCompany'));

        $factory->register('MyCompany', ProviderMock::class);

        $this->assertCustomProvider($factory);
        $this->assertTrue($factory->has('github'), 'Built-in providers must be kept');
    }

    public function testCustomProviderFromConstructor()
    {
        $factory = new CollectionFactory(['MyCompany' => ProviderMock::class]);

        $this->assertCustomProvider($factory);
        $this->assertFalse($factory->has('github'), 'Built-in providers must be replaced');
    }

    private function assertCustomProvider(CollectionFactory $factory): void
    {
        foreach (['MyCompany', 'mycompany'] as $name) {
            $this->assertTrue($factory->has($name));
            $this->assertInstanceOf(ProviderMock::class, $factory->factory($name, [
                'applicationId' => 'applicationIdTest',
                'applicationSecret' => 'applicationSecretTest'
            ], $this->getService()));
        }
    }
}
