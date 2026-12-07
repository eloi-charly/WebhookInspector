<?php

namespace App\Form;

use App\Dto\HmacValidationData;
use App\Entity\CapturedRequest;
use App\Entity\HmacConfiguration;
use App\Repository\CapturedRequestRepository;
use App\Repository\HmacConfigurationRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class HmacValidationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('capturedRequest', EntityType::class, [
                'class' => CapturedRequest::class,
                'label' => 'Requête capturée',
                'choice_label' => static fn (CapturedRequest $capturedRequest): string => sprintf(
                    '%s · %s · %s · %s',
                    $capturedRequest->getIdentifier(),
                    $capturedRequest->getMethod() ?? '—',
                    $capturedRequest->getEndpoint()?->getName() ?? 'Sans endpoint',
                    $capturedRequest->getReceivedAt()?->format('d/m/Y H:i') ?? '—',
                ),
                'choice_attr' => static fn (CapturedRequest $capturedRequest): array => [
                    'data-endpoint' => (string) $capturedRequest->getEndpoint()?->getId(),
                ],
                'query_builder' => static fn (CapturedRequestRepository $repository) => $repository
                    ->createQueryBuilder('captured_request')
                    ->orderBy('captured_request.receivedAt', 'DESC')
                    ->addOrderBy('captured_request.id', 'DESC'),
                'placeholder' => 'Choisir une requête capturée',
                'attr' => ['class' => 'app-input'],
                'row_attr' => ['class' => 'app-field'],
            ])
            ->add('hmacConfiguration', EntityType::class, [
                'class' => HmacConfiguration::class,
                'label' => 'Configuration HMAC',
                'choice_label' => static fn (HmacConfiguration $configuration): string => sprintf(
                    '%s · %s · %s',
                    $configuration->getName(),
                    $configuration->getAlgorithm()->label(),
                    $configuration->getEncoding()->label(),
                ),
                'choice_attr' => static fn (HmacConfiguration $configuration): array => [
                    'data-endpoint' => (string) $configuration->getEndpoint()?->getId(),
                ],
                'query_builder' => static fn (HmacConfigurationRepository $repository) => $repository
                    ->createQueryBuilder('hmac')
                    ->addSelect('endpoint')
                    ->innerJoin('hmac.endpoint', 'endpoint')
                    ->orderBy('endpoint.name', 'ASC')
                    ->addOrderBy('hmac.name', 'ASC'),
                'placeholder' => 'Choisir une configuration HMAC',
                'attr' => ['class' => 'app-input'],
                'row_attr' => ['class' => 'app-field'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => HmacValidationData::class,
            'csrf_protection' => false,
            'method' => 'GET',
        ]);
    }
}
