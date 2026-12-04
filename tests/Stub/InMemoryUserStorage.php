<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry\Tests\Stub;

use Nette\Security\IIdentity;
use Nette\Security\UserStorage;

/**
 * User storage that counts reads, to prove the user state is read lazily.
 */
final class InMemoryUserStorage implements UserStorage
{

	public int $reads = 0;

	public IIdentity|null $identity = null;

	/**
	 * @return array{bool, IIdentity|null, int|null}
	 */
	public function getState(): array
	{
		$this->reads++;

		return [$this->identity !== null, $this->identity, null];
	}

	public function saveAuthentication(IIdentity $identity): void
	{
		$this->identity = $identity;
	}

	public function clearAuthentication(bool $clearIdentity): void
	{
		$this->identity = null;
	}

	public function setExpiration(string|null $expire, bool $clearIdentity): void
	{
	}

}
