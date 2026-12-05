<?php

namespace DatabunkerPro\Tests;

use DatabunkerPro\DatabunkerproApi;
use PHPUnit\Framework\TestCase;

class DatabunkerproAPITest extends TestCase
{
    private $api;
    private static $serverAvailable = false;
    private static $tenantName;
    private static $apiToken;
    private const API_URL = 'https://pro.databunker.org';

    public static function setUpBeforeClass(): void
    {
        // Fetch tenant credentials from DatabunkerPro test environment
        $ch = curl_init('https://databunker.org/api/newtenant.php');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $response = curl_exec($ch);
        if ($response) {
            $data = json_decode($response, true);
            if ($data && isset($data['status']) && $data['status'] === 'ok') {
                self::$tenantName = $data['tenantname'];
                self::$apiToken = $data['xtoken'];
                self::$serverAvailable = true;
                echo "\nSuccessfully connected to DatabunkerPro server\n";
                echo "Tenant: " . self::$tenantName . "\n";
                echo "API URL: " . self::API_URL . "\n";
            }
        }
    }

    protected function setUp(): void
    {
        if (!self::$serverAvailable) {
            $this->markTestSkipped('DatabunkerPro server is not available or credentials could not be obtained');
        }
        $this->api = new DatabunkerproApi(
            self::API_URL,
            self::$apiToken,
            self::$tenantName
        );
    }

    public function testCreateUser()
    {
        echo "\nTesting user creation...\n";
        $profile = [
            'email' => 'test' . rand(1000, 999999) . '@example.com',
            'name' => 'Test User ' . rand(1000, 999999),
            'phone' => rand(1000, 999999)
        ];
        $result = $this->api->createUser($profile);
        $this->assertIsArray($result, 'Response should be an array');
        $this->assertArrayHasKey('status', $result, 'Response should have status key');
        $this->assertEquals('ok', $result['status'], 'Status should be ok');
        $this->assertArrayHasKey('token', $result, 'Response should have token key');
        echo "Created user with email: " . $profile['email'] . "\n";
        return $profile['email'];
    }

    public function testGetUser()
    {
        echo "\nTesting user retrieval...\n";
        $email = $this->testCreateUser();
        $result = $this->api->getUser('email', $email);
        $this->assertIsArray($result, 'Response should be an array');
        $this->assertArrayHasKey('status', $result, 'Response should have status key');
        $this->assertEquals('ok', $result['status'], 'Status should be ok');
        $this->assertArrayHasKey('profile', $result, 'Response should have profile key');
        echo "Retrieved user with email: " . $email . "\n";
        return $email;
    }

    public function testUpdateUser()
    {
        echo "\nTesting user update...\n";
        $email = $this->testGetUser();
        $profile = [
            'name' => 'Updated Test User',
            'phone' => '+9876543210'
        ];
        $result = $this->api->updateUser('email', $email, $profile);
        $this->assertIsArray($result, 'Response should be an array');
        $this->assertArrayHasKey('status', $result, 'Response should have status key');
        $this->assertEquals('ok', $result['status'], 'Status should be ok');
        // Verify the update
        $updatedUser = $this->api->getUser('email', $email);
        $this->assertEquals($profile['name'], $updatedUser['profile']['name'], 'Name should be updated');
        $this->assertEquals($profile['phone'], $updatedUser['profile']['phone'], 'Phone should be updated');
        echo "Updated user with email: " . $email . "\n";
        echo "New name: " . $profile['name'] . "\n";
        echo "New phone: " . $profile['phone'] . "\n";
    }

    public function testFileTagsAndDownload()
    {
        echo "\nTesting files...\n";
        $email = $this->testCreateUser();
        $content = 'file content ' . rand(1000, 999999);
        $file = $this->api->createFile('email', $email, 'notes.txt', base64_encode($content), [
            'mimetype' => 'text/plain',
            'tags' => ['kyc', 'notes']
        ]);
        $this->assertEquals('ok', $file['status']);
        $uuid = $file['fileuuid'];

        $meta = $this->api->getFile('email', $email, ['fileuuid' => $uuid]);
        $this->assertEquals('ok', $meta['status']);
        $this->assertArrayNotHasKey('filedata', $meta, 'Metadata only without full');
        $full = $this->api->getFile('email', $email, ['tag' => 'kyc', 'full' => true]);
        $this->assertEquals($content, base64_decode($full['filedata']));
        $this->assertEquals($content, $this->api->downloadFile('email', $email, $uuid));

        $this->assertContains('verified', $this->api->addFileTags('email', $email, $uuid, ['verified'])['tags']);
        $this->assertNotContains('notes', $this->api->deleteFileTags('email', $email, $uuid, ['notes'])['tags']);
        $tags = $this->api->renameFileTag('email', $email, $uuid, 'verified', 'approved')['tags'];
        $this->assertEqualsCanonicalizing(['approved', 'kyc'], $tags);
        $this->api->deleteFile('email', $email, $uuid);
    }

    public function testTokenTags()
    {
        echo "\nTesting token tags...\n";
        $tag = 'hr' . rand(1000, 999999);
        $token = $this->api->createToken('string', 'tagged-' . rand(1000, 999999), ['tags' => [$tag, 'pii']]);
        $this->assertEquals('ok', $token['status']);
        $this->assertContains($tag, $token['tags']);
        $uuid = $token['tokenuuid'];

        $this->assertContains('payroll', $this->api->addTokenTags($uuid, ['payroll'])['tags']);
        $this->assertNotContains('pii', $this->api->deleteTokenTags($uuid, ['pii'])['tags']);
        $tags = $this->api->renameTokenTag($uuid, 'payroll', 'salary')['tags'];
        $this->assertEqualsCanonicalizing([$tag, 'salary'], $tags);

        $unlock = $this->api->bulkListUnlock();
        $byTag = $this->api->bulkListTokensByTag($unlock['unlockuuid'], $tag);
        $this->assertEquals('ok', $byTag['status']);
        $this->assertCount(1, $byTag['rows']);
        $this->assertEquals($uuid, $byTag['rows'][0]['tokenuuid']);
        $this->api->deleteToken($uuid);
    }
} 