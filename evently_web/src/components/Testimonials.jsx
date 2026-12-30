import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { motion } from 'framer-motion';
import api from '../api/axios';
import './Testimonials.css';

const container = {
  hidden: {},
  show: { transition: { staggerChildren: 0.08 } },
};

const rise = {
  hidden: { opacity: 0, y: 20 },
  show: {
    opacity: 1,
    y: 0,
    transition: { duration: 0.6, ease: [0.22, 1, 0.36, 1] },
  },
};

export default function Testimonials() {
  const [reviews, setReviews] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    api.get('/api/reviews/showcase')
      .then((res) => setReviews(res.data || []))
      .catch(() => setReviews([]))
      .finally(() => setLoading(false));
  }, []);

  const total = reviews.length;
  const average = total > 0
    ? (reviews.reduce((sum, r) => sum + (r.rating || 0), 0) / total).toFixed(1)
    : '0.0';

  const distribution = [5, 4, 3, 2, 1].map((star) => {
    const count = reviews.filter((r) => r.rating === star).length;
    const pct = total > 0 ? Math.round((count / total) * 100) : 0;
    return { star, pct };
  });

  return (
    <section className="testimonials" id="testimonials">
      <div className="testimonials__inner">
        <header className="testimonials__head">
          <div>
            <p className="testimonials__kicker">What people say</p>
            <h2 className="testimonials__heading">Reviews from real events.</h2>
          </div>
          <p className="testimonials__lead">
            Every review is tied to a completed booking. No anonymous ratings, no paid placements.
          </p>
        </header>

        {loading ? (
          <div className="testimonials__loading">Loading reviews…</div>
        ) : reviews.length === 0 ? (
          <div className="testimonials__empty">
            <p>No reviews yet — book a provider and leave the first review.</p>
          </div>
        ) : (
          <motion.div
            className="testimonials__grid"
            variants={container}
            initial="hidden"
            whileInView="show"
            viewport={{ once: true, amount: 0.15 }}
          >
            {/* Left — aggregate panel */}
            <motion.aside className="testimonials__panel" variants={rise}>
              <span className="testimonials__panel-label">Average rating</span>
              <div className="testimonials__score">
                <span className="testimonials__score-num">{average}</span>
                <span className="testimonials__score-of">/ 5</span>
              </div>
              <div className="testimonials__stars" aria-label={`${average} out of 5`}>
                {'★'.repeat(Math.round(Number(average)))}
                <span className="testimonials__stars--dim">
                  {'★'.repeat(5 - Math.round(Number(average)))}
                </span>
              </div>
              <p className="testimonials__panel-meta">
                Based on {total} review{total === 1 ? '' : 's'}
              </p>

              <div className="testimonials__bars">
                {distribution.map(({ star, pct }) => (
                  <Bar key={star} label={`${star}★`} pct={pct} />
                ))}
              </div>

              <p className="testimonials__panel-note">
                Only clients with a completed booking can leave a review.
              </p>
            </motion.aside>

            {/* Right — testimonial mosaic */}
            <div className="testimonials__list">
              {reviews.map((r) => (
                <Link
                  key={r.id}
                  to={`/providers/${r.provider.id}`}
                  style={{ textDecoration: 'none', color: 'inherit', display: 'block' }}
                >
                  <motion.figure className="testimonial" variants={rise}>
                    <div className="testimonial__stars">
                      {'★'.repeat(r.rating || 0)}
                      <span className="testimonial__stars--dim">
                        {'★'.repeat(5 - (r.rating || 0))}
                      </span>
                    </div>
                    <blockquote className="testimonial__quote">
                      “{r.comment || 'Great service!'}”
                    </blockquote>
                    <figcaption className="testimonial__by">
                      <span className="testimonial__name">{r.client || 'Anonymous'}</span>
                      <span className="testimonial__role">
                        {r.provider.business_name}
                        {r.provider.category ? ` — ${r.provider.category}` : ''}
                      </span>
                    </figcaption>
                  </motion.figure>
                </Link>
              ))}
            </div>
          </motion.div>
        )}
      </div>
    </section>
  );
}

function Bar({ label, pct }) {
  return (
    <div className="testimonials__bar-row">
      <span className="testimonials__bar-label">{label}</span>
      <div className="testimonials__bar-track">
        <div className="testimonials__bar-fill" style={{ width: `${pct}%` }} />
      </div>
      <span className="testimonials__bar-pct">{pct}%</span>
    </div>
  );
}