<?php

namespace DatabunkerPro;

use Exception;

class DatabunkerproApi {
    private $baseURL;
    private $xBunkerToken;
    private $xBunkerTenant;
    private $verifySsl;

    // $verifySsl defaults to true so TLS certificates are validated on every request.
    // Only pass false for a self-hosted instance using a self-signed certificate in a
    // trusted/dev network — disabling it exposes traffic (tokens + PII) to MITM attacks.
    public function __construct($baseURL, $xBunkerToken = '', $xBunkerTenant = '', $verifySsl = true) {
        $this->baseURL = $baseURL;
        $this->xBunkerToken = $xBunkerToken;
        $this->xBunkerTenant = $xBunkerTenant;
        $this->verifySsl = $verifySsl;
    }

    private function makeRequest($endpoint, $data = null, $requestMetadata = null) {
        $headers = [
            'Content-Type: application/json'
        ];
        if ($this->xBunkerToken) {
            $headers[] = 'X-Bunker-Token: ' . $this->xBunkerToken;
        }
        if ($this->xBunkerTenant) {
            $headers[] = 'X-Bunker-Tenant: ' . $this->xBunkerTenant;
        }
        $url = $this->baseURL . '/v2/' . $endpoint;
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $this->verifySsl);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $this->verifySsl ? 2 : 0);
        if ($data || $requestMetadata) {
            $bodyData = $data ? $data : [];
            if ($requestMetadata) {
                $bodyData['request_metadata'] = $requestMetadata;
            }
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($bodyData));
        }
        try {
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($response === false) {
                throw new Exception('cURL error: ' . curl_error($ch));
            }
            $result = json_decode($response, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Error decoding JSON response: ' . json_last_error_msg());
            }
            return $result;
        } catch (Exception $e) {
            throw new Exception('Error making request: ' . $e->getMessage());
        }
    }

    public function rawRequest($endpoint, $data = null, $requestMetadata = null) {
        $headers = [
            'Content-Type: application/json'
        ];
        if ($this->xBunkerToken) {
            $headers[] = 'X-Bunker-Token: ' . $this->xBunkerToken;
        }
        if ($this->xBunkerTenant) {
            $headers[] = 'X-Bunker-Tenant: ' . $this->xBunkerTenant;
        }
        $url = $this->baseURL . '/v2/' . $endpoint;
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $this->verifySsl);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $this->verifySsl ? 2 : 0);
        if ($data || $requestMetadata) {
            $bodyData = $data ? $data : [];
            if ($requestMetadata) {
                $bodyData['request_metadata'] = $requestMetadata;
            }
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($bodyData));
        }
        $response = curl_exec($ch);
        return $response;
    }

    // User Management
    public function createUser($profile, $options = [], $requestMetadata = null) {
        $data = ['profile' => $profile];
        if (isset($options['groupname'])) {
            if (is_numeric($options['groupname']) && intval($options['groupname']) == $options['groupname']) {
                $data['groupid'] = intval($options['groupname']);
            } else {
                $data['groupname'] = $options['groupname'];
            }
        } elseif (isset($options['groupid'])) {
            $data['groupid'] = intval($options['groupid']);
        }
        if (isset($options['rolename'])) {
            if (is_numeric($options['rolename']) && intval($options['rolename']) == $options['rolename']) {
                $data['roleid'] = intval($options['rolename']);
            } else {
                $data['rolename'] = $options['rolename'];
            }
        } elseif (isset($options['roleid'])) {
            $data['roleid'] = intval($options['roleid']);
        }
        if (isset($options['slidingtime'])) {
            $data['slidingtime'] = $options['slidingtime'];
        }
        if (isset($options['finaltime'])) {
            $data['finaltime'] = $options['finaltime'];
        }
        return $this->makeRequest('UserCreate', $data, $requestMetadata);
    }

    public function createUsersBulk($records, $options = [], $requestMetadata = null) {
        $data = [
            'records' => array_map(function($record) {
                $userData = ['profile' => $record['profile']];
                
                if (isset($record['groupname'])) {
                    if (is_numeric($record['groupname']) && intval($record['groupname']) == $record['groupname']) {
                        $userData['groupid'] = intval($record['groupname']);
                    } else {
                        $userData['groupname'] = $record['groupname'];
                    }
                } elseif (isset($record['groupid'])) {
                    $userData['groupid'] = intval($record['groupid']);
                }

                if (isset($record['rolename'])) {
                    if (is_numeric($record['rolename']) && intval($record['rolename']) == $record['rolename']) {
                        $userData['roleid'] = intval($record['rolename']);
                    } else {
                        $userData['rolename'] = $record['rolename'];
                    }
                } elseif (isset($record['roleid'])) {
                    $userData['roleid'] = intval($record['roleid']);
                }
                
                return $userData;
            }, $records)
        ];

        if (isset($options['finaltime'])) {
            $data['finaltime'] = $options['finaltime'];
        }
        if (isset($options['slidingtime'])) {
            $data['slidingtime'] = $options['slidingtime'];
        }

        return $this->makeRequest('UserCreateBulk', $data, $requestMetadata);
    }

    public function getUser($mode, $identity, $requestMetadata = null) {
        return $this->makeRequest('UserGet', ['mode' => $mode, 'identity' => $identity], $requestMetadata);
    }

    public function updateUser($mode, $identity, $profile, $requestMetadata = null) {
        return $this->makeRequest('UserUpdate', ['mode' => $mode, 'identity' => $identity, 'profile' => $profile], $requestMetadata);
    }

    public function requestUserUpdate($mode, $identity, $profile, $requestMetadata = null) {
        return $this->makeRequest('UserUpdateRequest', ['mode' => $mode, 'identity' => $identity, 'profile' => $profile], $requestMetadata);
    }

    public function patchUser($mode, $identity, $patch, $requestMetadata = null) {
        return $this->makeRequest('UserPatch', ['mode' => $mode, 'identity' => $identity, 'patch' => $patch], $requestMetadata);
    }

    public function requestUserPatch($mode, $identity, $patch, $requestMetadata = null) {
        return $this->makeRequest('UserPatchRequest', ['mode' => $mode, 'identity' => $identity, 'patch' => $patch], $requestMetadata);
    }

    public function deleteUser($mode, $identity, $requestMetadata = null) {
        return $this->makeRequest('UserDelete', ['mode' => $mode, 'identity' => $identity], $requestMetadata);
    }

    public function deleteUsersBulk($users, $requestMetadata = null) {
        return $this->makeRequest('UserDeleteBulk', ['users' => $users], $requestMetadata);
    }

    public function listUserVersions($mode, $identity, $requestMetadata = null) {
        return $this->makeRequest('UserListVersions', ['mode' => $mode, 'identity' => $identity], $requestMetadata);
    }

    public function requestUserDeletion($mode, $identity, $requestMetadata = null) {
        return $this->makeRequest('UserDeleteRequest', ['mode' => $mode, 'identity' => $identity], $requestMetadata);
    }

    public function searchUser($identity, $unlockuuid, $requestMetadata = null) {
        $data = ['identity' => $identity, 'unlockuuid' => $unlockuuid];
        return $this->makeRequest('UserSearch', $data, $requestMetadata);
    }

    // Create user API Access Token
    public function createUserXToken($mode, $identity, $options = [], $requestMetadata = null) {
        $data = array_merge(['mode' => $mode, 'identity' => $identity], $options);
        return $this->makeRequest('XTokenCreateForUser', $data, $requestMetadata);
    }

    public function createRoleXToken($roleref, $options = [], $requestMetadata = null) {
        $data = $options;
        if (is_numeric($roleref) && intval($roleref) == $roleref) {
            $data['roleid'] = intval($roleref);
        } else {
            $data['rolename'] = $roleref;
        }
        return $this->makeRequest('XTokenCreateForRole', $data, $requestMetadata);
    }

    // User Request Management
    public function getUserRequest($requestuuid, $requestMetadata = null) {
        return $this->makeRequest('UserRequestGet', ['requestuuid' => $requestuuid], $requestMetadata);
    }

    public function listUserRequests($mode, $identity, $offset = 0, $limit = 10, $requestMetadata = null) {
        return $this->makeRequest('UserRequestListUserRequests', ['mode' => $mode, 'identity' => $identity, 'offset' => $offset, 'limit' => $limit], $requestMetadata);
    }

    public function cancelUserRequest($requestuuid, $options = [], $requestMetadata = null) {
        $data = ['requestuuid' => $requestuuid];
        if (isset($options['reason'])) {
            $data['reason'] = $options['reason'];
        }
        return $this->makeRequest('UserRequestCancel', $data, $requestMetadata);
    }

    public function approveUserRequest($requestuuid, $options = [], $requestMetadata = null) {
        $data = ['requestuuid' => $requestuuid];
        if (isset($options['reason'])) {
            $data['reason'] = $options['reason'];
        }
        return $this->makeRequest('UserRequestApprove', $data, $requestMetadata);
    }

    // App Data Management
    public function createAppData($mode, $identity, $appname, $appdata, $requestMetadata = null) {
        return $this->makeRequest('AppdataCreate', ['mode' => $mode, 'identity' => $identity, 'appname' => $appname, 'appdata' => $appdata], $requestMetadata);
    }

    // $version: return the app data as it was at that version; null for the current one
    public function getAppData($mode, $identity, $appname, $version = null, $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity, 'appname' => $appname];
        if ($version !== null) {
            $data['version'] = $version;
        }
        return $this->makeRequest('AppdataGet', $data, $requestMetadata);
    }

    public function updateAppData($mode, $identity, $appname, $appdata, $requestMetadata = null) {
        return $this->makeRequest('AppdataUpdate', ['mode' => $mode, 'identity' => $identity, 'appname' => $appname, 'appdata' => $appdata], $requestMetadata);
    }

    public function requestAppDataUpdate($mode, $identity, $appname, $appdata, $requestMetadata = null) {
        return $this->makeRequest('AppdataUpdateRequest', ['mode' => $mode, 'identity' => $identity, 'appname' => $appname, 'appdata' => $appdata], $requestMetadata);
    }

    public function listAppDataNames($mode, $identity, $requestMetadata = null) {
        return $this->makeRequest('AppdataListUserAppNames', ['mode' => $mode, 'identity' => $identity], $requestMetadata);
    }

    public function listAppNames($requestMetadata = null) {
        return $this->makeRequest('AppdataListAppNames', null, $requestMetadata);
    }

    public function deleteAppData($mode, $identity, $appname, $requestMetadata = null) {
        return $this->makeRequest('AppdataDelete', ['mode' => $mode, 'identity' => $identity, 'appname' => $appname], $requestMetadata);
    }

    public function listAppDataVersions($mode, $identity, $appname, $requestMetadata = null) {
        return $this->makeRequest('AppdataListVersions', ['mode' => $mode, 'identity' => $identity, 'appname' => $appname], $requestMetadata);
    }

    // File Storage
    public function createFile($mode, $identity, $filename, $filedata, $options = [], $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity, 'filename' => $filename, 'filedata' => $filedata];
        foreach (['mimetype', 'tags', 'slidingtime', 'finaltime'] as $key) {
            if (isset($options[$key])) {
                $data[$key] = $options[$key];
            }
        }
        return $this->makeRequest('FileCreate', $data, $requestMetadata);
    }

    // Select by fileuuid, filename or tag; metadata only unless 'full' => true adds base64 filedata
    public function getFile($mode, $identity, $options = [], $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity];
        foreach (['fileuuid', 'filename', 'tag'] as $key) {
            if (isset($options[$key])) {
                $data[$key] = $options[$key];
            }
        }
        if (!empty($options['full'])) {
            $data['full'] = true;
        }
        return $this->makeRequest('FileGet', $data, $requestMetadata);
    }

    // Returns the decrypted file content as a string of bytes
    public function downloadFile($mode, $identity, $fileuuid, $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity, 'fileuuid' => $fileuuid];
        return $this->rawRequest('FileDownload', $data, $requestMetadata);
    }

    public function listUserFiles($mode, $identity, $tag = null, $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity];
        if ($tag !== null) {
            $data['tag'] = $tag;
        }
        return $this->makeRequest('FileListUserFiles', $data, $requestMetadata);
    }

    public function addFileTags($mode, $identity, $fileuuid, $tags, $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity, 'fileuuid' => $fileuuid, 'tags' => $tags];
        return $this->makeRequest('FileAddTags', $data, $requestMetadata);
    }

    public function deleteFileTags($mode, $identity, $fileuuid, $tags, $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity, 'fileuuid' => $fileuuid, 'tags' => $tags];
        return $this->makeRequest('FileDeleteTags', $data, $requestMetadata);
    }

    public function renameFileTag($mode, $identity, $fileuuid, $tag, $newtag, $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity, 'fileuuid' => $fileuuid, 'tag' => $tag, 'newtag' => $newtag];
        return $this->makeRequest('FileRenameTag', $data, $requestMetadata);
    }

    public function deleteFile($mode, $identity, $fileuuid, $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity, 'fileuuid' => $fileuuid];
        return $this->makeRequest('FileDelete', $data, $requestMetadata);
    }

    // Legal Basis Management
    public function createLegalBasis($options, $requestMetadata = null) {
        return $this->makeRequest('LegalBasisCreate', $options, $requestMetadata);
    }

    public function updateLegalBasis($brief, $options, $requestMetadata = null) {
        $data = array_merge(['brief' => $brief], $options);
        return $this->makeRequest('LegalBasisUpdate', $data, $requestMetadata);
    }

    public function deleteLegalBasis($brief, $requestMetadata = null) {
        return $this->makeRequest('LegalBasisDelete', ['brief' => $brief], $requestMetadata);
    }

    public function listAgreements($requestMetadata = null) {
        return $this->makeRequest('LegalBasisListAgreements', null, $requestMetadata);
    }

    // Agreement Management
    public function acceptAgreement($mode, $identity, $brief, $options = [], $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity, 'brief' => $brief];
        if (isset($options['agreementmethod'])) {
            $data['agreementmethod'] = $options['agreementmethod'];
        }
        if (isset($options['lastmodifiedby'])) {
            $data['lastmodifiedby'] = $options['lastmodifiedby'];
        }
        if (isset($options['referencecode'])) {
            $data['referencecode'] = $options['referencecode'];
        }
        if (isset($options['starttime'])) {
            $data['starttime'] = $options['starttime'];
        }
        if (isset($options['finaltime'])) {
            $data['finaltime'] = $options['finaltime'];
        }
        if (isset($options['status'])) {
            $data['status'] = $options['status'];
        }
        return $this->makeRequest('AgreementAccept', $data, $requestMetadata);
    }

    public function getUserAgreement($mode, $identity, $brief, $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity, 'brief' => $brief];
        return $this->makeRequest('AgreementGet', $data, $requestMetadata);
    }

    public function listUserAgreements($mode, $identity, $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity];
        return $this->makeRequest('AgreementListUserAgreements', $data, $requestMetadata);
    }

    public function cancelAgreement($mode, $identity, $brief, $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity, 'brief' => $brief];
        return $this->makeRequest('AgreementCancel', $data, $requestMetadata);
    }

    public function requestAgreementCancellation($mode, $identity, $brief, $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity, 'brief' => $brief];
        return $this->makeRequest('AgreementCancelRequest', $data, $requestMetadata);
    }

    public function revokeAllAgreements($brief, $requestMetadata = null) {
        $data = ['brief' => $brief];
        return $this->makeRequest('AgreementRevokeAll', $data, $requestMetadata);
    }

    // Processing Activity Management
    public function listProcessingActivities($requestMetadata = null) {
        return $this->makeRequest('ProcessingActivityListActivities', null, $requestMetadata);
    }

    public function createProcessingActivity($options, $requestMetadata = null) {
        return $this->makeRequest('ProcessingActivityCreate', $options, $requestMetadata);
    }

    public function updateProcessingActivity($activity, $options, $requestMetadata = null) {
        $data = array_merge(['activity' => $activity], $options);
        return $this->makeRequest('ProcessingActivityUpdate', $data, $requestMetadata);
    }

    public function deleteProcessingActivity($activity, $requestMetadata = null) {
        $data = ['activity' => $activity];
        return $this->makeRequest('ProcessingActivityDelete', $data, $requestMetadata);
    }

    public function linkProcessingActivityToLegalBasis($activity, $brief, $requestMetadata = null) {
        $data = ['activity' => $activity, 'brief' => $brief];
        return $this->makeRequest('ProcessingActivityLinkLegalBasis', $data, $requestMetadata);
    }

    public function unlinkProcessingActivityFromLegalBasis($activity, $brief, $requestMetadata = null) {
        $data = ['activity' => $activity, 'brief' => $brief];
        return $this->makeRequest('ProcessingActivityUnlinkLegalBasis', $data, $requestMetadata);
    }

    // Group Management
    public function createGroup($options, $requestMetadata = null) {
        return $this->makeRequest('GroupCreate', $options, $requestMetadata);
    }

    public function getGroup($groupref, $requestMetadata = null) {
        $data = [];
        if (is_numeric($groupref) && intval($groupref) == $groupref) {
            $data['groupid'] = intval($groupref);
        } else {
            $data['groupname'] = $groupref;
        }
        return $this->makeRequest('GroupGet', $data, $requestMetadata);
    }

    public function listAllGroups($requestMetadata = null) {
        return $this->makeRequest('GroupListAllGroups', null, $requestMetadata);
    }

    public function listUserGroups($mode, $identity, $requestMetadata = null) {
        return $this->makeRequest('GroupListUserGroups', ['mode' => $mode, 'identity' => $identity], $requestMetadata);
    }

    public function updateGroup($groupid, $options, $requestMetadata = null) {
        $data = array_merge(['groupid' => $groupid], $options);
        return $this->makeRequest('GroupUpdate', $data, $requestMetadata);
    }

    public function deleteGroup($groupref, $requestMetadata = null) {
        $data = [];
        if (is_numeric($groupref) && intval($groupref) == $groupref) {
            $data['groupid'] = intval($groupref);
        } else {
            $data['groupname'] = $groupref;
        }
        return $this->makeRequest('GroupDelete', $data, $requestMetadata);
    }

    public function removeUserFromGroup($mode, $identity, $groupref, $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity];
        if (is_numeric($groupref) && intval($groupref) == $groupref) {
            $data['groupid'] = intval($groupref);
        } else {
            $data['groupname'] = $groupref;
        }
        return $this->makeRequest('GroupDeleteUser', $data, $requestMetadata);
    }

    public function addUserToGroup($mode, $identity, $groupref, $roleref = null, $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity];
        if (is_numeric($groupref) && intval($groupref) == $groupref) {
            $data['groupid'] = intval($groupref);
        } else {
            $data['groupname'] = $groupref;
        }
        if ($roleref) {
            if (is_numeric($roleref) && intval($roleref) == $roleref) {
                $data['roleid'] = intval($roleref);
            } else {
                $data['rolename'] = $roleref;
            }
        }
        return $this->makeRequest('GroupAddUser', $data, $requestMetadata);
    }

    // Token Management (for example for credit cards)
    public function createToken($tokentype, $record, $options = [], $requestMetadata = null) {
        $data = array_merge(['tokentype' => $tokentype, 'record' => $record], $options);
        return $this->makeRequest('TokenCreate', $data, $requestMetadata);
    }

    public function createTokensBulk($records, $options = [], $requestMetadata = null) {
        $data = array_merge(['records' => $records], $options);
        return $this->makeRequest('TokenCreateBulk', $data, $requestMetadata);
    }

    public function getToken($token, $requestMetadata = null) {
        $data = ['token' => $token];
        return $this->makeRequest('TokenGet', $data, $requestMetadata);
    }

    public function deleteToken($token, $requestMetadata = null) {
        $data = ['token' => $token];
        return $this->makeRequest('TokenDelete', $data, $requestMetadata);
    }

    public function addTokenTags($token, $tags, $requestMetadata = null) {
        return $this->makeRequest('TokenAddTags', ['token' => $token, 'tags' => $tags], $requestMetadata);
    }

    public function deleteTokenTags($token, $tags, $requestMetadata = null) {
        return $this->makeRequest('TokenDeleteTags', ['token' => $token, 'tags' => $tags], $requestMetadata);
    }

    public function renameTokenTag($token, $tag, $newtag, $requestMetadata = null) {
        return $this->makeRequest('TokenRenameTag', ['token' => $token, 'tag' => $tag, 'newtag' => $newtag], $requestMetadata);
    }

    // Audit Management
    public function listUserAuditEvents($mode, $identity, $offset = 0, $limit = 10, $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity, 'offset' => $offset, 'limit' => $limit];
        return $this->makeRequest('AuditListUserEvents', $data, $requestMetadata);
    }

    public function getAuditEvent($auditeventuuid, $requestMetadata = null) {
        $data = ['auditeventuuid' => $auditeventuuid];
        return $this->makeRequest('AuditGetEvent', $data, $requestMetadata);
    }

    // Tenant Management
    public function createTenant($options, $requestMetadata = null) {
        return $this->makeRequest('TenantCreate', $options, $requestMetadata);
    }

    public function getTenant($tenantid, $requestMetadata = null) {
        $data = ['tenantid' => $tenantid];
        return $this->makeRequest('TenantGet', $data, $requestMetadata);
    }

    public function updateTenant($tenantid, $options, $requestMetadata = null) {
        $data = array_merge(['tenantid' => $tenantid], $options);
        return $this->makeRequest('TenantUpdate', $data, $requestMetadata);
    }

    public function deleteTenant($tenantid, $requestMetadata = null) {
        $data = ['tenantid' => $tenantid];
        return $this->makeRequest('TenantDelete', $data, $requestMetadata);
    }

    public function listTenants($offset = 0, $limit = 10, $requestMetadata = null) {
        $data = ['offset' => $offset, 'limit' => $limit];
        return $this->makeRequest('TenantListTenants', $data, $requestMetadata);
    }

    // Role Management
    public function createRole($options, $requestMetadata = null) {
        return $this->makeRequest('RoleCreate', $options, $requestMetadata);
    }

    public function updateRole($roleid, $options, $requestMetadata = null) {
        $data = array_merge(['roleid' => $roleid], $options);
        return $this->makeRequest('RoleUpdate', $data, $requestMetadata);
    }

    public function linkPolicy($roleref, $policyref, $requestMetadata = null) {
        $data = [];
        if (is_numeric($roleref) && intval($roleref) == $roleref) {
            $data['roleid'] = intval($roleref);
        } else {
            $data['rolename'] = $roleref;
        }
        if (is_numeric($policyref) && intval($policyref) == $policyref) {
            $data['policyid'] = intval($policyref);
        } else {
            $data['policyname'] = $policyref;
        }
        return $this->makeRequest('RoleLinkPolicy', $data, $requestMetadata);
    }

    // Policy Management
    public function createPolicy($options, $requestMetadata = null) {
        return $this->makeRequest('PolicyCreate', $options, $requestMetadata);
    }

    public function updatePolicy($policyid, $options, $requestMetadata = null) {
        $data = array_merge(['policyid' => $policyid], $options);
        return $this->makeRequest('PolicyUpdate', $data, $requestMetadata);
    }

    public function getPolicy($policyref, $requestMetadata = null) {
        $data = [];
        if (is_numeric($policyref) && intval($policyref) == $policyref) {
            $data['policyid'] = intval($policyref);
        } else {
            $data['policyname'] = $policyref;
        }
        return $this->makeRequest('PolicyGet', $data, $requestMetadata);
    }

    public function listPolicies($requestMetadata = null) {
        return $this->makeRequest('PolicyListAllPolicies', null, $requestMetadata);
    }

    // Bulk Operations
    public function bulkListUnlock($requestMetadata = null) {
        return $this->makeRequest('BulkListUnlock', null, $requestMetadata);
    }

    public function bulkListUsers($unlockuuid, $offset = 0, $limit = 10, $requestMetadata = null) {
        $data = ['unlockuuid' => $unlockuuid, 'offset' => $offset, 'limit' => $limit];
        return $this->makeRequest('BulkListUsers', $data, $requestMetadata);
    }

    public function bulkListAllUsers($unlockuuid, $offset = 0, $limit = 10, $requestMetadata = null) {
        $data = ['unlockuuid' => $unlockuuid, 'offset' => $offset, 'limit' => $limit];
        return $this->makeRequest('BulkListAllUsers', $data, $requestMetadata);
    }

    public function bulkListGroupUsers($unlockuuid, $groupref, $offset = 0, $limit = 10, $requestMetadata = null) {
        $data = ['unlockuuid' => $unlockuuid, 'offset' => $offset, 'limit' => $limit];
        if (is_numeric($groupref) && intval($groupref) == $groupref) {
            $data['groupid'] = intval($groupref);
        } else {
            $data['groupname'] = $groupref;
        }
        return $this->makeRequest('BulkListGroupUsers', $data, $requestMetadata);
    }

    public function bulkListAllUserRequests($unlockuuid, $offset = 0, $limit = 10, $requestMetadata = null) {
        $data = ['unlockuuid' => $unlockuuid, 'offset' => $offset, 'limit' => $limit];
        return $this->makeRequest('BulkListAllUserRequests', $data, $requestMetadata);
    }

    public function bulkListAllAuditEvents($unlockuuid, $offset = 0, $limit = 10, $requestMetadata = null) {
        $data = ['unlockuuid' => $unlockuuid, 'offset' => $offset, 'limit' => $limit];
        return $this->makeRequest('BulkListAllAuditEvents', $data, $requestMetadata);
    }

    public function bulkListFilesByTag($unlockuuid, $tag, $offset = 0, $limit = 10, $requestMetadata = null) {
        $data = ['unlockuuid' => $unlockuuid, 'tag' => $tag, 'offset' => $offset, 'limit' => $limit];
        return $this->makeRequest('BulkListFilesByTag', $data, $requestMetadata);
    }

    public function bulkListTokens($unlockuuid, $tokens, $requestMetadata = null) {
        $data = ['unlockuuid' => $unlockuuid, 'tokens' => $tokens];
        return $this->makeRequest('BulkListTokens', $data, $requestMetadata);
    }

    // A single tag only; results are under 'rows'
    public function bulkListTokensByTag($unlockuuid, $tag, $offset = 0, $limit = 10, $requestMetadata = null) {
        $data = ['unlockuuid' => $unlockuuid, 'tag' => $tag, 'offset' => $offset, 'limit' => $limit];
        return $this->makeRequest('BulkListTokensByTag', $data, $requestMetadata);
    }

    public function bulkDeleteTokens($unlockuuid, $tokens, $requestMetadata = null) {
        $data = ['unlockuuid' => $unlockuuid, 'tokens' => $tokens];
        return $this->makeRequest('BulkDeleteTokens', $data, $requestMetadata);
    }

    // Session Management
    public function upsertSession($sessionuuid, $sessiondata, $options = [], $requestMetadata = null) {
        $data = array_merge(['sessionuuid' => $sessionuuid, 'sessiondata' => $sessiondata], $options);
        return $this->makeRequest('SessionUpsert', $data, $requestMetadata);
    }

    public function deleteSession($sessionuuid, $requestMetadata = null) {
        $data = ['sessionuuid' => $sessionuuid];
        return $this->makeRequest('SessionDelete', $data, $requestMetadata);
    }

    public function listUserSessions($mode, $identity, $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity];
        return $this->makeRequest('SessionListUserSessions', $data, $requestMetadata);
    }

    public function getSession($sessionuuid, $requestMetadata = null) {
        $data = ['sessionuuid' => $sessionuuid];
        return $this->makeRequest('SessionGet', $data, $requestMetadata);
    }

    public function getUserProfiles($mode, $identity, $unlockuuid, $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity, 'unlockuuid' => $unlockuuid];
        return $this->makeRequest('SystemGetUserProfiles', $data, $requestMetadata);
    }

    public function getUserHTMLReport($mode, $identity, $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity];
        return $this->makeRequest('SystemGetUserHTMLReport', $data, $requestMetadata);
    }

    public function getUserReport($mode, $identity, $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity];
        return $this->makeRequest('SystemGetUserReport', $data, $requestMetadata);
    }

    public function getSystemStats($requestMetadata = null) {
        return $this->makeRequest('SystemGetSystemStats', null, $requestMetadata);
    }

    public function setLicenseKey($licensekey, $requestMetadata = null) {
        $data = ['licensekey' => $licensekey];
        return $this->makeRequest('SystemSetLicenseKey', $data, $requestMetadata);
    }

    public function searchUserProfiles($identity, $unlockuuid, $requestMetadata = null) {
        $data = ['identity' => $identity, 'unlockuuid' => $unlockuuid];
        return $this->makeRequest('SystemSearchUserProfiles', $data, $requestMetadata);
    }

    public function deleteUserProfiles($mode, $identity, $unlockuuid, $tenantref = null, $requestMetadata = null) {
        $data = ['mode' => $mode, 'identity' => $identity, 'unlockuuid' => $unlockuuid];
        if ($tenantref !== null) {
            if (is_numeric($tenantref) && intval($tenantref) == $tenantref) {
                $data['tenantid'] = intval($tenantref);
            } else {
                $data['tenantname'] = $tenantref;
            }
        }
        return $this->makeRequest('SystemDeleteUserProfiles', $data, $requestMetadata);
    }

    public function restoreUserProfile($token, $unlockuuid, $tenantref, $requestMetadata = null) {
        $data = ['token' => $token, 'unlockuuid' => $unlockuuid];
        if (is_numeric($tenantref) && intval($tenantref) == $tenantref) {
            $data['tenantid'] = intval($tenantref);
        } else {
            $data['tenantname'] = $tenantref;
        }
        return $this->makeRequest('SystemRestoreUserProfile', $data, $requestMetadata);
    }

    /**
     * Generates a new wrapping key from three Shamir's Secret Sharing keys
     * @param string $key1 - First Shamir secret sharing key
     * @param string $key2 - Second Shamir secret sharing key
     * @param string $key3 - Third Shamir secret sharing key
     * @param array|null $requestMetadata - Additional metadata to include with the request
     * @return array The generated wrapping key
     *
     * Response format:
     * {
     *   "status": "ok",
     *   "wrappingkey": "generated-wrapping-key-value"
     * }
     */
    public function generateWrappingKey($key1, $key2, $key3, $requestMetadata = null) {
        $data = ['key1' => $key1, 'key2' => $key2, 'key3' => $key3];
        return $this->makeRequest('SystemGenerateWrappingKey', $data, $requestMetadata);
    }

    public function parsePrometheusMetrics($metricsText) {
        $lines = explode("\n", $metricsText);
        $metrics = [];
        
        foreach ($lines as $line) {
            // Skip comments and empty lines
            if (strpos(trim($line), '#') === 0 || empty(trim($line))) continue;
            
            // Parse metric line
            if (preg_match('/^([a-zA-Z0-9_]+)(?:{([^}]+)})?\s+([0-9.]+)$/', $line, $matches)) {
                $name = $matches[1];
                $labels = isset($matches[2]) ? $matches[2] : '';
                $value = floatval($matches[3]);
                
                $metricKey = $labels ? "{$name}{{$labels}}" : $name;
                $metrics[$metricKey] = $value;
            }
        }
        
        return $metrics;
    }

    public function getSystemMetrics($requestMetadata = null) {
        $url = $this->baseURL . '/metrics';
        $headers = [];
        if ($this->xBunkerToken) {
            $headers[] = 'X-Bunker-Token: ' . $this->xBunkerToken;
        }
        $options = [
            'http' => [
                'method' => 'GET',
                'header' => $headers
            ]
        ];
        try {
            $context = stream_context_create($options);
            $metricsText = file_get_contents($url, false, $context);
            if ($metricsText === false) {
                throw new Exception('Failed to fetch metrics');
            }
            return $this->parsePrometheusMetrics($metricsText);
        } catch (Exception $error) {
            error_log('Error fetching metrics: ' . $error->getMessage());
            return [];
        }
    }

    public function createSharedRecord($mode, $identity, $options = [], $requestMetadata = null) {
        $data = [
            'mode' => $mode,
            'identity' => $identity
        ];
        if (isset($options['fields'])) {
            $data['fields'] = $options['fields'];
        }
        if (isset($options['partner'])) {
            $data['partner'] = $options['partner'];
        }
        if (isset($options['appname'])) {
            $data['appname'] = $options['appname'];
        }
        if (isset($options['finaltime'])) {
            $data['finaltime'] = $options['finaltime'];
        }
        return $this->makeRequest('SharedRecordCreate', $data, $requestMetadata);
    }

    public function getSharedRecord($recorduuid, $requestMetadata = null) {
        $data = ['recorduuid' => $recorduuid];
        return $this->makeRequest('SharedRecordGet', $data, $requestMetadata);
    }
}