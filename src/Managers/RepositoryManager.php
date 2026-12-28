<?php

namespace Kct\Managers;

use Kct\Repositories\DbEventRepository;
use Kct\Repositories\DepartmentRepository;
use Kct\Repositories\EventRepository;
use Kct\Repositories\MembershipRepository;
// use Kct\Repositories\RoadRepository;   trasy vypnuté, viz PostTypesManager
use KctDeps\DI\Container;
use KctDeps\Wpify\Model\Manager;

class RepositoryManager {
	public function __construct(
		private Manager $manager,
		Container $container,
		DbEventRepository $db_event_repository,
		EventRepository $event_repository,
		DepartmentRepository $department_repository,
		MembershipRepository $membership_repository
		// RoadRepository $road_repository      trasy vypnuté, viz PostTypesManager
		// PlaceRepository $place_repository    místa vypnutá, viz PostTypesManager
	) {
		foreach ( $manager->get_repositories() as $repository ) {
			$container->set( $repository::class, $repository );
		}

		$this->manager->register_repository( $db_event_repository );
		$this->manager->register_repository( $event_repository );
		$this->manager->register_repository( $department_repository );
		$this->manager->register_repository( $membership_repository );
		// $this->manager->register_repository( $road_repository );
		// $this->manager->register_repository( $place_repository );
	}
}
